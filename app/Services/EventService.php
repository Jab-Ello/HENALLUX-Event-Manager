<?php

namespace App\Services;

use App\Events\EventCreated;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event as EventFacade;

class EventService
{
    public function __construct(private readonly EventStandService $stands)
    {
    }

    public function create(array $data, User $creator): Event
    {
        $event = Event::create([
            'name' => $data['name'],
            'address' => $data['address'],
            'description' => $data['description'] ?? null,
            'practical_info' => $data['practical_info'] ?? null,
            'event_date' => $data['event_date'],
            'registration_open' => $data['registration_open'] ?? true,
            'registration_deadline' => $data['registration_deadline'] ?? null,
            'max_registrations' => $data['max_registrations'] ?? null,
            'created_by' => $creator->id,
        ]);

        $this->syncTags($event, $data);
        $this->syncTimeSlots($event, $data['time_slots'] ?? []);
        $this->stands->syncStands($event, $data['stands'] ?? []);

        EventFacade::dispatch(new EventCreated($event->fresh()));

        return $event;
    }

    public function update(Event $event, array $data): Event
    {
        $event->update([
            'name' => $data['name'],
            'address' => $data['address'],
            'description' => $data['description'] ?? null,
            'practical_info' => $data['practical_info'] ?? null,
            'event_date' => $data['event_date'],
            'registration_open' => $data['registration_open'] ?? $event->registration_open,
            'registration_deadline' => $data['registration_deadline'] ?? null,
            'max_registrations' => $data['max_registrations'] ?? null,
        ]);

        $this->syncTags($event, $data);
        $this->syncTimeSlots($event, $data['time_slots'] ?? []);
        $this->stands->syncStands($event, $data['stands'] ?? []);

        return $event->fresh();
    }

    /**
     * Un evenement peut cibler plusieurs domaines, plusieurs sections, ou
     * aucun des deux (auquel cas il est ouvert a tous - voir Event::isEligible()).
     */
    private function syncTags(Event $event, array $data): void
    {
        $event->domains()->sync($data['domain_ids'] ?? []);
        $event->sections()->sync($data['section_ids'] ?? []);
    }

    /**
     * Remplace les tranches horaires de l'evenement par la liste soumise. Les
     * champs saisis ne sont que des heures (ex: "10:00"), combinees avec la
     * date de l'evenement pour former les dateTime stockes - inutile de
     * repeter la date pour chaque creneau. Les lignes portant un 'id' existant
     * sont mises a jour en place (les professeurs inscrits a ces creneaux le
     * restent) ; les autres sont creees ; celles qui ont disparu sont
     * supprimees, et retirees au passage des inscriptions qui les avaient
     * choisies (cascade sur registration_time_slot) : chaque creneau comptant
     * pour 1 evenement, la charge des professeurs concernes diminue d'autant
     * (une inscription qui n'a plus aucun creneau compte encore pour 1, voir
     * Registration::countedEvents()).
     */
    private function syncTimeSlots(Event $event, array $slots): void
    {
        $day = Carbon::parse($event->event_date)->format('Y-m-d');
        $keptIds = [];

        foreach ($slots as $slot) {
            if (blank($slot['starts_at'] ?? null) || blank($slot['ends_at'] ?? null)) {
                continue;
            }

            $attributes = [
                'label' => $slot['label'] ?? null,
                'starts_at' => "{$day} {$slot['starts_at']}",
                'ends_at' => "{$day} {$slot['ends_at']}",
            ];

            if (! empty($slot['id']) && $event->timeSlots()->whereKey($slot['id'])->exists()) {
                $event->timeSlots()->whereKey($slot['id'])->update($attributes);
                $keptIds[] = (int) $slot['id'];
            } else {
                $keptIds[] = $event->timeSlots()->create($attributes)->id;
            }
        }

        $event->timeSlots()->whereNotIn('id', $keptIds)->delete();
    }

    public function delete(Event $event): void
    {
        $event->delete();
    }

    public function toggleRegistration(Event $event): Event
    {
        $event->update(['registration_open' => ! $event->registration_open]);

        return $event->fresh();
    }
}
