<?php

namespace App\Services;

use App\Enums\RegistrationStatus;
use App\Models\Domain;
use App\Models\Event;
use App\Models\EventStand;
use App\Models\Registration;
use App\Models\Section;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Agrège les statistiques affichées sur la page admin "Statistiques" :
 * chiffres globaux, ventilations par domaine/section, stands à surveiller et
 * détail par évènement. Tout est dérivé des inscriptions actives existantes
 * (aucune donnée n'est stockée spécifiquement pour cette page).
 */
class StatisticsService
{
    public function overview(int $eventsPerPage = 5): array
    {
        return [
            'totals' => $this->totals(),
            'attendance' => $this->attendanceSummary(),
            'perDomain' => $this->perDomain(),
            'perSection' => $this->perSection(),
            'standsNeedingAttention' => $this->standsNeedingAttention(),
            'topEvents' => $this->topEvents(),
            'events' => $this->perEvent($eventsPerPage),
        ];
    }

    private function totals(): array
    {
        $eventsCount = Event::count();
        $upcomingCount = Event::where('event_date', '>=', now())->count();
        $activeCount = Registration::where('status', RegistrationStatus::Active)->count();
        $cancelledCount = Registration::where('status', RegistrationStatus::Cancelled)->count();
        $totalRegistrations = $activeCount + $cancelledCount;

        return [
            'events_count' => $eventsCount,
            'upcoming_count' => $upcomingCount,
            'past_count' => $eventsCount - $upcomingCount,
            'active_registrations_count' => $activeCount,
            'cancelled_registrations_count' => $cancelledCount,
            'cancellation_rate' => $totalRegistrations > 0 ? round($cancelledCount / $totalRegistrations * 100) : null,
            'avg_registrations_per_event' => $eventsCount > 0 ? round($activeCount / $eventsCount, 1) : 0.0,
            'professeurs_count' => User::query()->professeurs()->count(),
        ];
    }

    private function attendanceSummary(): array
    {
        $pastActive = Registration::query()
            ->where('status', RegistrationStatus::Active)
            ->whereHas('event', fn ($query) => $query->where('event_date', '<', now()));

        $eligibleCount = (clone $pastActive)->count();
        $reportedCount = (clone $pastActive)->whereNotNull('attendance_count')->count();
        $totalAttendance = (int) (clone $pastActive)->sum('attendance_count');

        return [
            'eligible_count' => $eligibleCount,
            'reported_count' => $reportedCount,
            'reporting_rate' => $eligibleCount > 0 ? round($reportedCount / $eligibleCount * 100) : null,
            'total_attendance' => $totalAttendance,
        ];
    }

    /**
     * @return Collection<int, array>
     */
    private function perDomain(): Collection
    {
        return Domain::query()
            ->withCount(['users as professeurs_count' => fn ($query) => $query->professeurs()])
            ->withCount('events')
            ->orderBy('name')
            ->get()
            ->map(function (Domain $domain) {
                $activeRegistrations = Registration::query()
                    ->where('status', RegistrationStatus::Active)
                    ->whereHas('event', fn ($query) => $query->whereHas(
                        'domains', fn ($q) => $q->where('domains.id', $domain->id)
                    ))
                    ->count();

                return [
                    'domain' => $domain,
                    'professeurs_count' => $domain->professeurs_count,
                    'events_count' => $domain->events_count,
                    'active_registrations_count' => $activeRegistrations,
                    'avg_registrations_per_professeur' => $domain->professeurs_count > 0
                        ? round($activeRegistrations / $domain->professeurs_count, 1)
                        : 0.0,
                ];
            });
    }

    /**
     * @return Collection<int, array>
     */
    private function perSection(): Collection
    {
        return Section::query()
            ->with('domain')
            ->withCount('users')
            ->orderBy('name')
            ->get()
            ->map(fn (Section $section) => [
                'section' => $section,
                'professeurs_count' => $section->users_count,
                'active_registrations_count' => Registration::query()
                    ->where('status', RegistrationStatus::Active)
                    ->whereHas('user', fn ($query) => $query->where('section_id', $section->id))
                    ->count(),
            ]);
    }

    /**
     * Stands d'évènements à venir dont l'effectif est sous le minimum requis.
     *
     * @return Collection<int, EventStand>
     */
    private function standsNeedingAttention(): Collection
    {
        return EventStand::query()
            ->with('event')
            ->whereNotNull('min_profs')
            ->whereHas('event', fn ($query) => $query->where('event_date', '>=', now()))
            ->withCount(['activeRegistrations'])
            ->get()
            ->filter(fn (EventStand $stand) => $stand->active_registrations_count < $stand->min_profs)
            ->sortBy(fn (EventStand $stand) => $stand->event->event_date)
            ->values();
    }

    /**
     * @return Collection<int, array>
     */
    private function topEvents(int $limit = 5): Collection
    {
        return Event::query()
            ->with(['domains', 'sections'])
            ->withCount('activeRegistrations')
            ->orderByDesc('active_registrations_count')
            ->limit($limit)
            ->get();
    }

    /**
     * Détail par évènement (le plus récent en premier), pour le tableau
     * complet en bas de page. Paginé (au lieu de tout charger d'un coup) pour
     * que la page ne s'étende pas indéfiniment quand le nombre d'évènements
     * grandit ; la taille de page est choisie par l'admin (voir
     * StatisticsController).
     *
     * @return LengthAwarePaginator<int, array>
     */
    private function perEvent(int $perPage): LengthAwarePaginator
    {
        $paginator = Event::query()
            ->with(['domains', 'sections'])
            ->withCount('activeRegistrations')
            ->withSum(['stands as stands_max_profs' => fn ($query) => $query->whereNotNull('max_profs')], 'max_profs')
            ->withCount('stands')
            ->orderByDesc('event_date')
            ->paginate($perPage, pageName: 'page')
            ->withQueryString();

        $paginator->getCollection()->transform(function (Event $event) {
            $activeRegistrations = Registration::where('event_id', $event->id)
                ->where('status', RegistrationStatus::Active)
                ->get(['attendance_count']);

            return [
                'event' => $event,
                'active_registrations_count' => $event->active_registrations_count,
                'stands_count' => $event->stands_count,
                'stands_capacity' => $event->stands_max_profs,
                'attendance_total' => (int) $activeRegistrations->whereNotNull('attendance_count')->sum('attendance_count'),
                'attendance_reported_count' => $activeRegistrations->whereNotNull('attendance_count')->count(),
                'is_past' => $event->event_date->isPast(),
            ];
        });

        return $paginator;
    }
}
