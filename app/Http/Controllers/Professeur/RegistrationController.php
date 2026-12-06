<?php

namespace App\Http\Controllers\Professeur;

use App\Http\Controllers\Controller;
use App\Http\Requests\Professeur\StoreRegistrationRequest;
use App\Http\Requests\Professeur\UpdateAttendanceRequest;
use App\Models\Event;
use App\Models\Registration;
use App\Services\RegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class RegistrationController extends Controller
{
    public function __construct(private readonly RegistrationService $registrations)
    {
    }

    /**
     * Un professeur peut s'inscrire lui-meme : a une ou plusieurs tranches
     * horaires (ou "toute la journee") si l'evenement en propose, avec choix
     * facultatif d'un stand. Deja inscrit, il peut encore ajouter des
     * tranches. Rappel : seul un administrateur peut ensuite le desinscrire
     * ou retirer une tranche (aucune route de desinscription cote professeur).
     */
    public function store(StoreRegistrationRequest $request, Event $evenement): RedirectResponse
    {
        $data = $request->validated();

        $registration = $this->registrations->registerSelf(
            Auth::user(),
            $evenement,
            $data['time_slot_ids'] ?? [],
            $data['event_stand_id'] ?? null,
            $request->boolean('full_day'),
        );

        $counted = $registration->countedEvents();

        return back()->with('status', $registration->timeSlotsCount() > 0
            ? "Inscription enregistrée pour \"{$evenement->name}\" : {$counted} créneau(x), soit {$counted} évènement(s) comptabilisé(s)."
            : "Inscription enregistrée pour \"{$evenement->name}\".");
    }

    /**
     * Le professeur inscrit renseigne (facultativement) la frequentation
     * constatee, utilisee pour la page de statistiques.
     */
    public function updateAttendance(UpdateAttendanceRequest $request, Registration $inscription): RedirectResponse
    {
        $data = $request->validated();

        $this->registrations->recordAttendance($inscription, $data['attendance_count'] ?? null, $data['attendance_notes'] ?? null);

        return back()->with('status', 'Fréquentation enregistrée. Merci !');
    }
}
