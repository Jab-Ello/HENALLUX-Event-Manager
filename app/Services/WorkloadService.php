<?php

namespace App\Services;

use App\Enums\ComplianceStatus;
use App\Enums\RegistrationStatus;
use App\Enums\WorkloadInputType;
use App\Models\Registration;
use App\Models\User;
use App\Support\AcademicYear;
use Illuminate\Support\Collection;

/**
 * Cœur métier de la plateforme : calcule, pour un professeur, le nombre
 * d'évènements requis sur une période donnée, le nombre d'évènements auxquels
 * il est déjà inscrit, et le statut de conformité qui en découle.
 *
 * Pour respecter sa charge, un professeur doit s'inscrire à un certain NOMBRE
 * D'ÉVÈNEMENTS (peu importe leur durée réelle -- un évènement sans tranche
 * horaire compte pour "1" ; s'il propose des tranches horaires, chaque tranche
 * à laquelle le professeur est inscrit compte pour "1"). Le barème (nombre d'évènements par palier de charge de travail) est
 * configurable depuis l'interface admin -- voir WorkloadSettingsService et la
 * page "Configuration du site". Seuls les seuils eux-mêmes (catégories métier
 * fixes : 10/10ème, entre 5/10 et 10/10, 5/10ème, moins de 5/10ème) restent
 * codés ici.
 */
class WorkloadService
{
    public function __construct(private readonly WorkloadSettingsService $settings)
    {
    }

    public function requiredEventsForTenths(float $tenths): int
    {
        if ($tenths >= 10) {
            return $this->settings->tierEvents('full');
        }

        if ($tenths > 5) {
            return $this->settings->tierEvents('upper');
        }

        if ($tenths == 5.0) {
            return $this->settings->tierEvents('half');
        }

        return $this->settings->tierEvents('biennial'); // moins de 5/10ème : sur un cycle de 2 ans (voir isBiennial()).
    }

    public function isBiennial(float $tenths): bool
    {
        return $tenths < 5;
    }

    /**
     * Determine la periode (annuelle ou bisannuelle) applicable a un professeur
     * pour l'annee academique de reference donnee (annee academique courante
     * par defaut), ainsi que le nombre d'evenements requis sur cette periode.
     *
     * @return array{start_year: int, end_year: int, required_events: int, is_biennial: bool, label: string}
     */
    public function periodFor(User $user, ?int $referenceYear = null): array
    {
        $referenceYear ??= AcademicYear::current();

        if ($user->workload_input_type === WorkloadInputType::Events) {
            return [
                'start_year' => $referenceYear,
                'end_year' => $referenceYear,
                'required_events' => (int) ($user->workload_events_override ?? 0),
                'is_biennial' => false,
                'label' => AcademicYear::label($referenceYear),
            ];
        }

        $tenths = (float) ($user->workload_tenths ?? 0);

        if (! $this->isBiennial($tenths)) {
            return [
                'start_year' => $referenceYear,
                'end_year' => $referenceYear,
                'required_events' => $this->requiredEventsForTenths($tenths),
                'is_biennial' => false,
                'label' => AcademicYear::label($referenceYear),
            ];
        }

        $cycleReference = $user->workload_cycle_reference_year ?? $referenceYear;
        $offset = (($referenceYear - $cycleReference) % 2 + 2) % 2;
        $windowStart = $referenceYear - $offset;

        return [
            'start_year' => $windowStart,
            'end_year' => $windowStart + 1,
            'required_events' => $this->requiredEventsForTenths($tenths),
            'is_biennial' => true,
            'label' => AcademicYear::label($windowStart).' / '.AcademicYear::label($windowStart + 1),
        ];
    }

    /**
     * Nombre d'évènements comptabilisés pour le professeur sur la periode
     * donnee (telle que retournee par periodFor()), parmi ses inscriptions
     * actives a des evenements dont la date tombe dans cette periode.
     *
     * Une inscription sans tranche horaire compte pour 1 ; une inscription a
     * des tranches horaires compte pour 1 PAR tranche (voir
     * Registration::countedEvents()).
     */
    public function registeredEventsCount(User $user, array $period): int
    {
        [$start] = AcademicYear::bounds($period['start_year']);
        [, $end] = AcademicYear::bounds($period['end_year']);

        return $user->registrations()
            ->where('status', RegistrationStatus::Active)
            ->whereHas('event', function ($query) use ($start, $end) {
                $query->where('event_date', '>=', $start)->where('event_date', '<', $end);
            })
            ->withCount('timeSlots')
            ->get()
            ->sum(fn (Registration $registration) => $registration->countedEvents());
    }

    /**
     * Resume complet pour un professeur : periode, evenements requis/inscrits,
     * evenements restants et statut de conformite.
     *
     * @return array{
     *     period: array,
     *     required_events: int,
     *     events_count: int,
     *     remaining_events: int,
     *     status: ComplianceStatus,
     * }
     */
    public function summaryFor(User $user, ?int $referenceYear = null): array
    {
        $period = $this->periodFor($user, $referenceYear);
        $eventsCount = $this->registeredEventsCount($user, $period);
        $requiredEvents = $period['required_events'];

        $status = match (true) {
            $eventsCount === 0 => ComplianceStatus::NotStarted,
            $eventsCount >= $requiredEvents => ComplianceStatus::Compliant,
            default => ComplianceStatus::InProgress,
        };

        return [
            'period' => $period,
            'required_events' => $requiredEvents,
            'events_count' => $eventsCount,
            'remaining_events' => max(0, $requiredEvents - $eventsCount),
            'status' => $status,
        ];
    }

    /**
     * Vue d'ensemble pour le tableau de bord admin : un resume par professeur,
     * optionnellement filtre par domaine ou par statut.
     *
     * @return Collection<int, array{user: User, summary: array}>
     */
    public function complianceOverview(?int $domainId = null, ?ComplianceStatus $status = null): Collection
    {
        return User::query()
            ->professeurs()
            ->when($domainId, fn ($query) => $query->where('domain_id', $domainId))
            ->with('domain')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get()
            ->map(fn (User $user) => [
                'user' => $user,
                'summary' => $this->summaryFor($user),
            ])
            ->when($status, fn (Collection $rows) => $rows->filter(
                fn (array $row) => $row['summary']['status'] === $status
            )->values());
    }
}
