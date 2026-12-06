<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreEventRequest;
use App\Http\Requests\Admin\UpdateEventRequest;
use App\Models\Domain;
use App\Models\Event;
use App\Models\Section;
use App\Models\User;
use App\Services\Automation\AutomationService;
use App\Services\EventService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventController extends Controller
{
    /**
     * Colonnes triables depuis la liste des evenements, mappees vers leur
     * expression SQL reelle (evite d'exposer les noms de colonnes bruts dans l'URL
     * et empeche toute injection via le parametre `tri`).
     */
    private const SORTABLE_COLUMNS = [
        'nom' => 'name',
        'domaine' => 'domain_name',
        'date' => 'event_date',
        'inscrits' => 'active_registrations_count',
    ];

    public function __construct(
        private readonly EventService $events,
        private readonly AutomationService $automations,
    ) {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Event::class);

        $sort = $request->string('tri')->value();
        $direction = $request->string('direction')->lower()->value() === 'asc' ? 'asc' : 'desc';

        if (! array_key_exists($sort, self::SORTABLE_COLUMNS)) {
            $sort = 'date';
            $direction = 'desc';
        }

        return view('admin.events.index', [
            'events' => $this->sortedEvents($sort, $direction),
            'sort' => $sort,
            'direction' => $direction,
        ]);
    }

    /**
     * Tri en memoire pour la colonne "domaine" (issue d'une relation many-to-many,
     * pas d'une colonne de la table events) ; tri SQL classique pour les autres
     * colonnes. Les evenements ouverts a tous (aucun domaine taggue) sont tries
     * en dernier.
     */
    private function sortedEvents(string $sort, string $direction): \Illuminate\Support\Collection
    {
        $column = self::SORTABLE_COLUMNS[$sort];
        $query = Event::query()->with(['domains', 'sections'])->withCount('activeRegistrations');

        if ($column === 'domain_name') {
            $events = $query->get()->sortBy(
                fn (Event $event) => $event->domains->pluck('name')->sort()->implode(', ') ?: 'zzz',
                SORT_NATURAL | SORT_FLAG_CASE,
                $direction === 'desc'
            );

            return $events->values();
        }

        return $query->orderBy($column, $direction)->get();
    }

    public function create(): View
    {
        $this->authorize('create', Event::class);

        return view('admin.events.create', [
            'domains' => Domain::orderBy('name')->get(),
            'sections' => Section::with('domain')->orderBy('name')->get(),
        ]);
    }

    public function store(StoreEventRequest $request): RedirectResponse
    {
        $event = $this->events->create($request->validated(), $request->user());

        return redirect()->route('admin.evenements.show', $event)->with('status', 'Évènement créé.');
    }

    public function show(Event $evenement): View
    {
        $this->authorize('view', $evenement);

        $evenement->load([
            'domains',
            'sections',
            'stands' => fn ($query) => $query->with(['domains', 'sections'])->withCount('activeRegistrations'),
            'timeSlots' => fn ($query) => $query->withCount('activeRegistrations'),
            'activeRegistrations.user',
            'activeRegistrations.stand',
            'activeRegistrations.timeSlots',
        ]);

        // Professeurs que l'admin peut (encore) inscrire : ceux qui ne sont
        // pas inscrits, plus -- si l'evenement propose des tranches horaires --
        // ceux qui sont inscrits a une partie seulement des tranches (les
        // tranches choisies sont alors ajoutees a leur inscription).
        $slotsCount = $evenement->timeSlots->count();
        $registrationsByUser = $evenement->activeRegistrations->keyBy('user_id');

        $candidates = User::query()
            ->professeurs()
            ->with(['domain', 'section'])
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get()
            ->filter(function (User $professeur) use ($registrationsByUser, $slotsCount) {
                $registration = $registrationsByUser->get($professeur->id);

                return $registration === null || $registration->timeSlots->count() < $slotsCount;
            });

        return view('admin.events.show', [
            'event' => $evenement,
            'registrationsByUser' => $registrationsByUser,
            'availableProfesseurs' => $candidates->filter(fn (User $professeur) => $evenement->isEligible($professeur))->values(),
            'sections' => Section::with('domain')->orderBy('name')->get(),
            'mailTemplateStatuses' => $this->automations->statusForEvent($evenement),
        ]);
    }

    public function edit(Event $evenement): View
    {
        $this->authorize('update', $evenement);

        return view('admin.events.edit', [
            'event' => $evenement->load(['domains', 'sections', 'timeSlots', 'stands']),
            'domains' => Domain::orderBy('name')->get(),
            'sections' => Section::with('domain')->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateEventRequest $request, Event $evenement): RedirectResponse
    {
        $this->events->update($evenement, $request->validated());

        return redirect()->route('admin.evenements.show', $evenement)->with('status', 'Évènement mis à jour.');
    }

    public function destroy(Event $evenement): RedirectResponse
    {
        $this->authorize('delete', $evenement);

        $this->events->delete($evenement);

        return redirect()->route('admin.evenements.index')->with('status', 'Évènement supprimé.');
    }

    public function toggleRegistration(Event $evenement): RedirectResponse
    {
        $this->authorize('update', $evenement);

        $this->events->toggleRegistration($evenement);

        return back()->with('status', 'Statut des inscriptions mis à jour.');
    }
}
