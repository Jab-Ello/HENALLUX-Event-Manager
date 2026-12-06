<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ComplianceStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\User;
use App\Services\WorkloadService;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly WorkloadService $workload)
    {
    }

    /**
     * Vue d'ensemble generale pour piloter la gestion des evenements : ce qui
     * arrive bientot, qui a besoin d'une relance, acces rapides aux sections
     * de gestion. C'est la page d'atterrissage de l'admin apres connexion.
     */
    public function index(): View
    {
        $this->authorize('viewAny', Event::class);

        $upcomingEvents = Event::query()
            ->with(['domains', 'sections'])
            ->withCount('activeRegistrations')
            ->where('event_date', '>=', now())
            ->orderBy('event_date')
            ->limit(6)
            ->get();

        $closingSoon = Event::query()
            ->with(['domains', 'sections'])
            ->where('registration_open', true)
            ->whereNotNull('registration_deadline')
            ->whereBetween('registration_deadline', [now(), now()->addDays(7)])
            ->orderBy('registration_deadline')
            ->limit(5)
            ->get();

        $overview = $this->workload->complianceOverview();

        $professeursNeedingAttention = $overview
            ->filter(fn (array $row) => $row['summary']['status'] !== ComplianceStatus::Compliant)
            ->sortBy(fn (array $row) => $row['summary']['status'] === ComplianceStatus::NotStarted ? 0 : 1)
            ->take(5)
            ->values();

        return view('admin.dashboard.index', [
            'totalEvents' => Event::count(),
            'upcomingEventsCount' => Event::where('event_date', '>=', now())->count(),
            'totalProfesseurs' => User::query()->professeurs()->count(),
            'complianceRate' => $overview->isEmpty() ? null : round(
                $overview->where('summary.status', ComplianceStatus::Compliant)->count() / $overview->count() * 100
            ),
            'compliantCount' => $overview->where('summary.status', ComplianceStatus::Compliant)->count(),
            'inProgressCount' => $overview->where('summary.status', ComplianceStatus::InProgress)->count(),
            'notStartedCount' => $overview->where('summary.status', ComplianceStatus::NotStarted)->count(),
            'upcomingEvents' => $upcomingEvents,
            'closingSoon' => $closingSoon,
            'professeursNeedingAttention' => $professeursNeedingAttention,
            'now' => Carbon::now(),
        ]);
    }
}
