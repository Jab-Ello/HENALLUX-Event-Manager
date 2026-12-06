<?php

namespace App\Services;

use App\Enums\ComplianceStatus;
use App\Enums\RegistrationSource;
use App\Enums\RegistrationStatus;
use App\Events\RegistrationCancelled;
use App\Events\RegistrationCreated;
use App\Events\WorkloadCompleted;
use App\Models\Event;
use App\Models\EventStand;
use App\Models\EventTimeSlot;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event as EventFacade;
use Illuminate\Validation\ValidationException;

/**
 * Gère le cycle de vie d'une inscription. Rappel des règles métier :
 *  - un professeur ne voit et ne peut s'inscrire qu'aux évènements ouverts à
 *    tous ou ciblés sur son domaine et/ou sa section (voir Event::isEligible()) ;
 *  - un professeur peut s'inscrire lui-même tant que les inscriptions sont
 *    ouvertes, que la date limite n'est pas dépassée, que l'évènement n'a pas
 *    encore commencé (voir Event::registrationsCurrentlyOpen()) et qu'il
 *    reste de la place (max_registrations, voir ensureEventHasRoom()) ;
 *  - un évènement SANS tranche horaire compte pour 1 évènement dans la charge ;
 *  - si l'évènement propose des tranches horaires, le professeur en choisit
 *    une ou plusieurs (ou "toute la journée" = toutes), et CHAQUE tranche
 *    compte pour 1 évènement (voir Registration::countedEvents()). Il peut
 *    ensuite ajouter d'autres tranches à son inscription, mais pas en retirer ;
 *  - un stand est facultatif, sujet à éligibilité (domaine/section ou accès
 *    ouvert à tous) et à une capacité maximale (par professeur inscrit) ;
 *    l'administrateur peut aussi affecter à un stand (ou en retirer) un
 *    professeur déjà inscrit à l'évènement (voir assignStand()) ;
 *  - un professeur peut s'inscrire à plus d'évènements que nécessaire, mais
 *    ne peut jamais se désinscrire lui-même : seul un administrateur peut
 *    annuler une inscription ou en retirer une tranche horaire (ou en créer
 *    une manuellement, y compris hors délai/domaine si nécessaire).
 *
 * Il n'existe qu'UNE inscription par professeur et par évènement : les
 * tranches horaires choisies y sont rattachées (table registration_time_slot).
 *
 * Émet aussi, au moment de chaque action, les events métier correspondants
 * (RegistrationCreated, RegistrationCancelled, WorkloadCompleted) : ce
 * service ne connaît rien du système de mail/automatisation, qui réagit à
 * ces events de son côté (voir App\Listeners\Automation\HandleAutomationEvents
 * et App\Services\Automation\AutomationEngine).
 */
class RegistrationService
{
    public function __construct(
        private readonly WorkloadService $workload,
    ) {
    }

    /**
     * @param  list<int|string>  $timeSlotIds  tranches choisies (ignorées si l'évènement n'en propose pas)
     * @param  bool  $fullDay  "toute la journée" : inscrit à toutes les tranches de l'évènement
     */
    public function registerSelf(User $user, Event $event, array $timeSlotIds = [], ?int $standId = null, bool $fullDay = false): Registration
    {
        if (! $event->isEligible($user)) {
            throw ValidationException::withMessages([
                'registration' => 'Cet évènement ne concerne pas votre domaine ou votre section.',
            ]);
        }

        if (! $event->registrationsCurrentlyOpen()) {
            throw ValidationException::withMessages([
                'registration' => 'Les inscriptions à cet évènement sont fermées.',
            ]);
        }

        return $this->register($user, $event, RegistrationSource::Self, $timeSlotIds, $fullDay, $standId);
    }

    /**
     * @param  list<int|string>  $timeSlotIds
     */
    public function registerByAdmin(User $user, Event $event, array $timeSlotIds = [], ?int $standId = null, bool $fullDay = false): Registration
    {
        return $this->register($user, $event, RegistrationSource::Admin, $timeSlotIds, $fullDay, $standId);
    }

    private function register(
        User $user,
        Event $event,
        RegistrationSource $source,
        array $timeSlotIds,
        bool $fullDay,
        ?int $standId
    ): Registration {
        $existing = Registration::query()
            ->where('user_id', $user->id)
            ->where('event_id', $event->id)
            ->first();

        $slotIds = $this->resolveTimeSlots($event, $timeSlotIds, $fullDay);

        if ($existing && $existing->isActive()) {
            return $this->addTimeSlots($existing, $user, $slotIds, $source);
        }

        // Transaction + verrou sur le stand (voir resolveStand()) : sans
        // cela, deux inscriptions simultanées au DERNIER emplacement libre
        // d'un stand pourraient toutes les deux lire "il reste une place"
        // avant que l'une des deux n'enregistre la sienne, et dépasser ainsi
        // le nombre maximum de professeurs configuré (condition de course
        // classique "vérifier puis agir" / TOCTOU). Le verrou serialise les
        // deux tentatives : la seconde relit une capacité à jour une fois la
        // première validée.
        return DB::transaction(function () use ($event, $user, $source, $slotIds, $standId, $existing) {
            if ($source === RegistrationSource::Self) {
                $this->ensureEventHasRoom($event);
            }

            $standId = $this->resolveStand($event, $user, $standId, $source);

            // Capture avant la sauvegarde : c'est le passage effectif de cet
            // état à "Compliant" (et non le simple fait de l'être) qui
            // déclenche le template "charge complétée" -- voir afterRegister().
            $previousStatus = $this->workload->summaryFor($user)['status'];

            $attributes = [
                'status' => RegistrationStatus::Active,
                'event_stand_id' => $standId,
                'registered_by' => $source,
                'cancelled_by_user_id' => null,
                'cancelled_at' => null,
            ];

            if ($existing) {
                // Une inscription annulée existe déjà : on la réactive plutôt
                // que d'en créer une seconde (contrainte d'unicité user_id/event_id).
                $existing->fill($attributes)->save();
                $registration = $existing;
            } else {
                $registration = Registration::create($attributes + [
                    'user_id' => $user->id,
                    'event_id' => $event->id,
                ]);
            }

            // sync() et non attach() : une inscription réactivée repart des
            // seules tranches choisies cette fois-ci.
            $registration->timeSlots()->sync($slotIds);
            $registration = $registration->fresh();

            $this->afterRegister($registration, $user, $previousStatus);

            return $registration;
        });
    }

    /**
     * Le professeur est déjà inscrit à l'évènement : s'il en propose des
     * tranches horaires, on ajoute à son inscription celles qu'il n'avait pas
     * encore choisies (chacune comptant pour 1 évènement de plus). Ce n'est
     * pas une nouvelle inscription : RegistrationCreated n'est pas réémis,
     * seul WorkloadCompleted peut l'être si ces tranches complètent sa charge.
     *
     * @param  list<int>  $slotIds
     */
    private function addTimeSlots(Registration $registration, User $user, array $slotIds, RegistrationSource $source): Registration
    {
        if ($slotIds === []) {
            throw ValidationException::withMessages([
                'registration' => $source === RegistrationSource::Self
                    ? 'Vous êtes déjà inscrit(e) à cet évènement.'
                    : 'Ce professeur est déjà inscrit à cet évènement.',
            ]);
        }

        $alreadyChosen = $registration->timeSlots()->pluck('event_time_slots.id')->map(fn ($id) => (int) $id)->all();
        $newSlotIds = array_values(array_diff($slotIds, $alreadyChosen));

        if ($newSlotIds === []) {
            throw ValidationException::withMessages([
                'time_slot_ids' => count($slotIds) > 1
                    ? 'Déjà inscrit(e) à ces créneaux.'
                    : 'Déjà inscrit(e) à ce créneau.',
            ]);
        }

        return DB::transaction(function () use ($registration, $user, $newSlotIds) {
            $previousStatus = $this->workload->summaryFor($user)['status'];

            $registration->timeSlots()->syncWithoutDetaching($newSlotIds);
            $registration = $registration->fresh();

            $this->dispatchWorkloadCompletedIfReached($registration, $user, $previousStatus);

            return $registration;
        });
    }

    /**
     * Émet les events concernés par une inscription : toujours
     * RegistrationCreated, et WorkloadCompleted uniquement si cette
     * inscription fait passer le professeur à une charge d'évènements
     * complétée pour sa période en cours.
     */
    private function afterRegister(Registration $registration, User $user, ComplianceStatus $previousStatus): void
    {
        EventFacade::dispatch(new RegistrationCreated($registration));

        $this->dispatchWorkloadCompletedIfReached($registration, $user, $previousStatus);
    }

    /**
     * Transition, pas simple constat : un professeur déjà conforme qui
     * s'inscrit à un évènement (ou une tranche) supplémentaire ne redéclenche
     * pas l'event.
     */
    private function dispatchWorkloadCompletedIfReached(Registration $registration, User $user, ComplianceStatus $previousStatus): void
    {
        $newStatus = $this->workload->summaryFor($user)['status'];

        if ($newStatus === ComplianceStatus::Compliant && $previousStatus !== ComplianceStatus::Compliant) {
            EventFacade::dispatch(new WorkloadCompleted($registration));
        }
    }

    /**
     * Tranches horaires à retenir pour l'inscription, dans l'ordre horaire :
     *  - évènement sans tranche horaire : aucune (tout id fourni est ignoré) ;
     *  - "toute la journée" : toutes les tranches de l'évènement ;
     *  - sinon, au moins une tranche doit être choisie, et chacune doit
     *    appartenir à l'évènement.
     *
     * @param  list<int|string>  $timeSlotIds
     * @return list<int>
     */
    private function resolveTimeSlots(Event $event, array $timeSlotIds, bool $fullDay): array
    {
        $eventSlotIds = $event->timeSlots()->pluck('id')->map(fn ($id) => (int) $id)->all();

        if ($eventSlotIds === []) {
            return [];
        }

        if ($fullDay) {
            return $eventSlotIds;
        }

        $chosen = array_values(array_unique(array_map('intval', $timeSlotIds)));

        if ($chosen === []) {
            throw ValidationException::withMessages([
                'time_slot_ids' => 'Veuillez choisir au moins un créneau horaire.',
            ]);
        }

        if (array_diff($chosen, $eventSlotIds) !== []) {
            throw ValidationException::withMessages([
                'time_slot_ids' => "Ce créneau n'appartient pas à cet évènement.",
            ]);
        }

        return array_values(array_intersect($eventSlotIds, $chosen));
    }

    /**
     * Nombre maximum d'inscriptions de l'évènement (max_registrations,
     * facultatif) : un professeur ne peut plus s'inscrire lui-même une fois
     * l'évènement complet. L'administrateur, lui, peut toujours le dépasser
     * (inscription manuelle), comme pour la date limite.
     *
     * Verrouille la ligne de l'évènement (lockForUpdate), pour la même raison
     * que le stand (voir register()) : deux professeurs qui s'inscrivent en
     * même temps à la DERNIÈRE place ne doivent pas passer tous les deux.
     */
    private function ensureEventHasRoom(Event $event): void
    {
        $event = Event::query()->lockForUpdate()->findOrFail($event->id);

        if ($event->isFull()) {
            throw ValidationException::withMessages([
                'registration' => 'Cet évènement est complet.',
            ]);
        }
    }

    /**
     * Vérifie l'appartenance à l'évènement, l'éligibilité et la capacité
     * restante d'un stand choisi. Retourne l'id valide (ou null si aucun
     * stand n'a été choisi).
     *
     * Verrouille la ligne du stand (lockForUpdate) : appelée depuis
     * register(), déjà dans une transaction, pour éviter qu'une capacité
     * maximale soit dépassée par deux inscriptions simultanées (voir le
     * commentaire dans register()).
     */
    private function resolveStand(Event $event, User $user, ?int $standId, RegistrationSource $source): ?int
    {
        if ($standId === null) {
            return null;
        }

        $stand = $event->stands()->with(['domains', 'sections'])->lockForUpdate()->find($standId);

        if (! $stand) {
            throw ValidationException::withMessages([
                'event_stand_id' => "Ce stand n'appartient pas à cet évènement.",
            ]);
        }

        if (! $stand->isEligible($user)) {
            throw ValidationException::withMessages([
                'event_stand_id' => $source === RegistrationSource::Self
                    ? "Vous n'êtes pas éligible pour ce stand."
                    : "Ce professeur n'est pas éligible pour ce stand.",
            ]);
        }

        if ($stand->isFull()) {
            throw ValidationException::withMessages([
                'event_stand_id' => 'Ce stand a déjà atteint son nombre maximum de professeurs.',
            ]);
        }

        return $stand->id;
    }

    /**
     * Désinscription : réservée à l'administrateur (voir spécifications).
     */
    public function cancel(Registration $registration, User $admin): Registration
    {
        $registration->fill([
            'status' => RegistrationStatus::Cancelled,
            'cancelled_by_user_id' => $admin->id,
            'cancelled_at' => now(),
        ])->save();

        EventFacade::dispatch(new RegistrationCancelled($registration->fresh()));

        return $registration->fresh();
    }

    /**
     * Retire une tranche horaire d'une inscription active (administrateur
     * uniquement, comme toute désinscription) : le professeur reste inscrit
     * à ses autres tranches, et sa charge diminue d'1 évènement. Retirer la
     * DERNIÈRE tranche revient à le désinscrire complètement (voir cancel()).
     */
    public function removeTimeSlot(Registration $registration, EventTimeSlot $slot, User $admin): Registration
    {
        if (! $registration->isActive() || ! $registration->timeSlots()->whereKey($slot->id)->exists()) {
            throw ValidationException::withMessages([
                'time_slot_ids' => "Ce professeur n'est pas inscrit à ce créneau.",
            ]);
        }

        if ($registration->timeSlots()->count() <= 1) {
            return $this->cancel($registration, $admin);
        }

        $registration->timeSlots()->detach($slot->id);

        return $registration->fresh();
    }

    /**
     * Affecte à un stand un professeur DÉJÀ inscrit à l'évènement
     * (administrateur, bouton "+" de la carte "Stands"). Une inscription ne
     * porte que sur un seul stand : s'il en tenait déjà un autre, il y est
     * déplacé. Mêmes règles d'éligibilité et de capacité qu'à l'inscription,
     * et même verrou sur le stand contre un dépassement simultané de la
     * capacité (voir resolveStand() et register()).
     */
    public function assignStand(EventStand $stand, User $professeur): Registration
    {
        return DB::transaction(function () use ($stand, $professeur) {
            $stand = EventStand::query()->with(['domains', 'sections'])->lockForUpdate()->findOrFail($stand->id);

            $registration = Registration::query()
                ->where('event_id', $stand->event_id)
                ->where('user_id', $professeur->id)
                ->where('status', RegistrationStatus::Active)
                ->first();

            if (! $registration) {
                throw ValidationException::withMessages([
                    'stand_assignment' => "{$professeur->full_name} doit d'abord être inscrit(e) à cet évènement.",
                ]);
            }

            if ((int) $registration->event_stand_id === $stand->id) {
                throw ValidationException::withMessages([
                    'stand_assignment' => "{$professeur->full_name} est déjà affecté(e) à ce stand.",
                ]);
            }

            if (! $stand->isEligible($professeur)) {
                throw ValidationException::withMessages([
                    'stand_assignment' => "{$professeur->full_name} n'est pas éligible pour ce stand (domaine ou section).",
                ]);
            }

            if ($stand->isFull()) {
                throw ValidationException::withMessages([
                    'stand_assignment' => 'Ce stand a déjà atteint son nombre maximum de professeurs.',
                ]);
            }

            $registration->update(['event_stand_id' => $stand->id]);

            return $registration->fresh();
        });
    }

    /**
     * Retire un professeur d'un stand (administrateur, bouton "x" à côté de
     * son nom) : il reste inscrit à l'évènement et à ses tranches horaires,
     * simplement sans stand.
     */
    public function removeFromStand(EventStand $stand, User $professeur): Registration
    {
        $registration = $stand->activeRegistrations()->where('user_id', $professeur->id)->first();

        if (! $registration) {
            throw ValidationException::withMessages([
                'stand_assignment' => "{$professeur->full_name} n'est pas affecté(e) à ce stand.",
            ]);
        }

        $registration->update(['event_stand_id' => null]);

        return $registration->fresh();
    }

    /**
     * Le professeur inscrit renseigne (facultativement) la fréquentation
     * constatée pour sa participation - voir la page statistiques admin.
     */
    public function recordAttendance(Registration $registration, ?int $count, ?string $notes): Registration
    {
        $registration->fill([
            'attendance_count' => $count,
            'attendance_notes' => $notes,
        ])->save();

        return $registration->fresh();
    }
}
