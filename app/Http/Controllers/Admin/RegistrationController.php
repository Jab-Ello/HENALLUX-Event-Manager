<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRegistrationRequest;
use App\Models\Event;
use App\Models\EventTimeSlot;
use App\Models\Registration;
use App\Models\User;
use App\Services\RegistrationService;
use Illuminate\Http\RedirectResponse;

class RegistrationController extends Controller
{
    public function __construct(private readonly RegistrationService $registrations)
    {
    }

    /**
     * Inscription manuelle d'un professeur par l'administrateur, avec choix
     * d'une ou plusieurs tranches horaires (ou "toute la journee") et d'un
     * stand facultatif. Si le professeur est deja inscrit, les tranches
     * choisies sont ajoutees a son inscription.
     */
    public function store(StoreRegistrationRequest $request, Event $evenement, User $professeur): RedirectResponse
    {
        $data = $request->validated();

        $registration = $this->registrations->registerByAdmin(
            $professeur,
            $evenement,
            $data['time_slot_ids'] ?? [],
            $data['event_stand_id'] ?? null,
            $request->boolean('full_day'),
        );

        $slots = $registration->timeSlotsCount();

        return back()->with('status', $slots > 0
            ? "{$professeur->full_name} est inscrit(e) à {$slots} créneau(x) de l'évènement."
            : "{$professeur->full_name} a été inscrit(e) à l'évènement.");
    }

    /**
     * Desinscription : reservee a l'administrateur.
     */
    public function destroy(Registration $inscription): RedirectResponse
    {
        $this->authorize('cancel', $inscription);

        $this->registrations->cancel($inscription, request()->user());

        return back()->with('status', 'Le professeur a été désinscrit de cet évènement.');
    }

    /**
     * Retire une seule tranche horaire d'une inscription (reserve a
     * l'administrateur, comme toute desinscription). Retirer la derniere
     * tranche desinscrit completement le professeur.
     */
    public function destroyTimeSlot(Registration $inscription, EventTimeSlot $creneau): RedirectResponse
    {
        $this->authorize('cancel', $inscription);

        $registration = $this->registrations->removeTimeSlot($inscription, $creneau, request()->user());

        return back()->with('status', $registration->isActive()
            ? "Créneau \"{$creneau->display_label}\" retiré de l'inscription de {$registration->user->full_name}."
            : 'Le professeur a été désinscrit de cet évènement.');
    }
}
