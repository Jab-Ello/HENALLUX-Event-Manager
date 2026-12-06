<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignStandProfesseurRequest;
use App\Http\Requests\Admin\StoreEventStandRequest;
use App\Http\Requests\Admin\UpdateEventStandRequest;
use App\Models\Domain;
use App\Models\Event;
use App\Models\EventStand;
use App\Models\Section;
use App\Models\User;
use App\Services\EventStandService;
use App\Services\RegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class EventStandController extends Controller
{
    public function __construct(
        private readonly EventStandService $stands,
        private readonly RegistrationService $registrations,
    ) {
    }

    public function create(Event $evenement): View
    {
        $this->authorize('create', EventStand::class);

        return view('admin.events.stands.create', [
            'event' => $evenement,
            'domains' => Domain::orderBy('name')->get(),
            'sections' => Section::orderBy('name')->get(),
        ]);
    }

    public function store(StoreEventStandRequest $request, Event $evenement): RedirectResponse
    {
        $this->stands->create($evenement, $request->validated());

        return redirect()->route('admin.evenements.show', $evenement)->with('status', 'Stand créé.');
    }

    public function edit(Event $evenement, EventStand $stand): View
    {
        $this->authorize('update', $stand);

        return view('admin.events.stands.edit', [
            'event' => $evenement,
            'stand' => $stand->load(['domains', 'sections']),
            'domains' => Domain::orderBy('name')->get(),
            'sections' => Section::orderBy('name')->get(),
        ]);
    }

    public function update(UpdateEventStandRequest $request, Event $evenement, EventStand $stand): RedirectResponse
    {
        $this->stands->update($stand, $request->validated());

        return redirect()->route('admin.evenements.show', $evenement)->with('status', 'Stand mis à jour.');
    }

    public function destroy(Event $evenement, EventStand $stand): RedirectResponse
    {
        $this->authorize('delete', $stand);

        $this->stands->delete($stand);

        return redirect()->route('admin.evenements.show', $evenement)->with('status', 'Stand supprimé.');
    }

    /**
     * Bouton "+" d'un stand (fiche de l'evenement) : y affecte un professeur
     * deja inscrit a l'evenement. Une inscription ne porte que sur un stand :
     * s'il en tenait un autre, il y est deplace (voir
     * RegistrationService::assignStand()).
     */
    public function assignProfesseur(AssignStandProfesseurRequest $request, Event $evenement, EventStand $stand): RedirectResponse
    {
        abort_unless((int) $stand->event_id === $evenement->id, 404);

        $professeur = User::findOrFail($request->validated('user_id'));
        $previousStand = $evenement->activeRegistrations()->where('user_id', $professeur->id)->first()?->stand;

        $this->registrations->assignStand($stand, $professeur);

        return back()->with('status', $previousStand && $previousStand->isNot($stand)
            ? "{$professeur->full_name} a été déplacé(e) du stand « {$previousStand->name} » vers « {$stand->name} »."
            : "{$professeur->full_name} a été ajouté(e) au stand « {$stand->name} ».");
    }

    /**
     * Bouton "x" a cote du nom d'un professeur affecte a un stand : il reste
     * inscrit a l'evenement, simplement sans stand.
     */
    public function removeProfesseur(Event $evenement, EventStand $stand, User $professeur): RedirectResponse
    {
        abort_unless((int) $stand->event_id === $evenement->id, 404);
        $this->authorize('update', $stand);

        $this->registrations->removeFromStand($stand, $professeur);

        return back()->with('status', "{$professeur->full_name} a été retiré(e) du stand « {$stand->name} ».");
    }
}
