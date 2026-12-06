<?php

namespace App\Http\Controllers\Professeur;

use App\Enums\RegistrationStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Registration;
use App\Services\WorkloadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class EventController extends Controller
{
    /**
     * Colonnes triables depuis "Mes évènements", mêmes principes que la liste
     * admin (voir Admin\EventController::SORTABLE_COLUMNS) : on ne laisse
     * jamais passer un nom de colonne brut dans la requête SQL.
     */
    private const SORTABLE_COLUMNS = [
        'nom' => 'name',
        'date' => 'event_date',
        'limite' => 'registration_deadline',
    ];

    public function __construct(private readonly WorkloadService $workload)
    {
    }

    /**
     * Liste des évènements auxquels le professeur connecté est éligible
     * (ouverts à tous, ou ciblés sur son domaine et/ou sa section), avec son
     * statut d'inscription pour chacun. Triable par colonne (par défaut, date
     * croissante : le prochain évènement en premier).
     *
     * En tri par date, les évènements passés sont toujours relégués en bas
     * de liste, sous l'intertitre "Évènements passés", du plus récent au plus
     * ancien : en tri croissant, la liste commençait sinon par les évènements
     * les plus anciens, et ceux à venir se retrouvaient noyés en bas de page.
     * Un évènement du jour reste dans les évènements à venir.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();

        $sort = $request->string('tri')->value();
        $direction = $request->string('direction')->lower()->value() === 'desc' ? 'desc' : 'asc';

        if (! array_key_exists($sort, self::SORTABLE_COLUMNS)) {
            $sort = 'date';
            $direction = 'asc';
        }

        // withCount('activeRegistrations') : TOUTES les inscriptions actives,
        // pour le statut "Complet" (voir Event::isFull()). Les inscriptions du
        // professeur sont chargées à part : chargées dans la relation
        // activeRegistrations (filtrée sur lui), elles fausseraient ce compte.
        $events = Event::query()
            ->with(['domains', 'sections'])
            ->withCount(['timeSlots', 'activeRegistrations'])
            ->orderBy(self::SORTABLE_COLUMNS[$sort], $direction)
            ->get()
            ->filter(fn (Event $event) => $event->isEligible($user))
            ->values();

        $firstPastIndex = null;

        if ($sort === 'date') {
            $startOfToday = now()->startOfDay();
            [$upcoming, $past] = $events->partition(fn (Event $event) => $event->event_date->greaterThanOrEqualTo($startOfToday));

            $events = $upcoming->values()->concat(
                $past->sortByDesc(fn (Event $event) => $event->event_date->getTimestamp())->values()
            );
            $firstPastIndex = $past->isEmpty() ? null : $upcoming->count();
        }

        $myRegistrations = Registration::query()
            ->where('user_id', $user->id)
            ->where('status', RegistrationStatus::Active)
            ->withCount('timeSlots')
            ->get()
            ->keyBy('event_id');

        return view('professeur.events.index', [
            'events' => $events,
            'myRegistrations' => $myRegistrations,
            'firstPastIndex' => $firstPastIndex,
            'summary' => $this->workload->summaryFor($user),
            'sort' => $sort,
            'direction' => $direction,
        ]);
    }

    public function show(Event $evenement): View
    {
        $this->authorize('view', $evenement);

        $user = Auth::user();

        $evenement->load(['domains', 'sections', 'timeSlots', 'stands.domains', 'stands.sections']);

        $registration = $evenement->activeRegistrations()
            ->with(['timeSlots', 'stand'])
            ->where('user_id', $user->id)
            ->first();

        // Tranches auxquelles le professeur peut encore s'inscrire (toutes
        // s'il n'est pas encore inscrit, sinon celles qu'il n'a pas choisies).
        $chosenSlotIds = $registration?->timeSlots->pluck('id') ?? collect();

        return view('professeur.events.show', [
            'event' => $evenement,
            'isRegistered' => $registration !== null,
            'registration' => $registration,
            'availableSlots' => $evenement->timeSlots->whereNotIn('id', $chosenSlotIds)->values(),
            'eligibleStands' => $evenement->stands->filter(fn ($stand) => $stand->isEligible($user))->values(),
        ]);
    }
}
