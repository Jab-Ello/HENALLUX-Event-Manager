<?php

namespace Tests\Unit;

use App\Enums\WorkloadInputType;
use App\Models\Domain;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Services\WorkloadService;
use App\Support\AcademicYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkloadServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_required_events_follow_the_official_scale(): void
    {
        $service = app(WorkloadService::class);

        $this->assertSame(4, $service->requiredEventsForTenths(10));
        $this->assertSame(3, $service->requiredEventsForTenths(7.5));
        $this->assertSame(3, $service->requiredEventsForTenths(6));
        $this->assertSame(2, $service->requiredEventsForTenths(5));
        $this->assertSame(1, $service->requiredEventsForTenths(3)); // bisannuel, voir isBiennial()
    }

    public function test_tenths_below_five_are_biennial(): void
    {
        $service = app(WorkloadService::class);

        $this->assertTrue($service->isBiennial(4.9));
        $this->assertFalse($service->isBiennial(5));
        $this->assertFalse($service->isBiennial(10));
    }

    public function test_compliance_status_progresses_from_not_started_to_compliant(): void
    {
        $domain = Domain::create(['name' => 'Technique']);
        $user = User::factory()->create([
            'domain_id' => $domain->id,
            'workload_input_type' => WorkloadInputType::Tenths,
            'workload_tenths' => 5, // 2 evenements requis
        ]);

        $service = app(WorkloadService::class);

        $summary = $service->summaryFor($user);
        $this->assertEquals(\App\Enums\ComplianceStatus::NotStarted, $summary['status']);

        $event = Event::factory()->forDomain($domain)->create([
            'event_date' => now()->addWeek(),
        ]);

        Registration::create([
            'user_id' => $user->id,
            'event_id' => $event->id,
            'status' => 'active',
            'registered_by' => 'self',
        ]);

        $summary = $service->summaryFor($user);
        $this->assertEquals(\App\Enums\ComplianceStatus::InProgress, $summary['status']);
        $this->assertSame(1, $summary['events_count']);

        $event2 = Event::factory()->forDomain($domain)->create([
            'event_date' => now()->addWeeks(2),
        ]);

        Registration::create([
            'user_id' => $user->id,
            'event_id' => $event2->id,
            'status' => 'active',
            'registered_by' => 'self',
        ]);

        $summary = $service->summaryFor($user);
        $this->assertEquals(\App\Enums\ComplianceStatus::Compliant, $summary['status']);
        $this->assertSame(2, $summary['events_count']);
    }

    public function test_biennial_period_spans_two_academic_years(): void
    {
        $domain = Domain::create(['name' => 'Technique']);
        $currentYear = AcademicYear::current();

        $user = User::factory()->create([
            'domain_id' => $domain->id,
            'workload_input_type' => WorkloadInputType::Tenths,
            'workload_tenths' => 3,
            'workload_cycle_reference_year' => $currentYear,
        ]);

        $service = app(WorkloadService::class);
        $period = $service->periodFor($user, $currentYear);

        $this->assertSame($currentYear, $period['start_year']);
        $this->assertSame($currentYear + 1, $period['end_year']);
        $this->assertTrue($period['is_biennial']);
        $this->assertSame(1, $period['required_events']);

        // L'annee suivante appartient toujours a la meme fenetre bisannuelle.
        $periodNextYear = $service->periodFor($user, $currentYear + 1);
        $this->assertSame($period['start_year'], $periodNextYear['start_year']);

        // Deux ans plus tard, on entame un nouveau cycle.
        $periodAfter = $service->periodFor($user, $currentYear + 2);
        $this->assertSame($currentYear + 2, $periodAfter['start_year']);
    }
}
