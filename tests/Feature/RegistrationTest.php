<?php

namespace Tests\Feature;

use App\Enums\AutomationAudienceType;
use App\Enums\AutomationTriggerType;
use App\Enums\UserRole;
use App\Enums\WorkloadInputType;
use App\Events\RegistrationCreated;
use App\Events\WorkloadCompleted;
use App\Models\Automation;
use App\Models\AutomationAction;
use App\Models\Domain;
use App\Models\EmailTemplate;
use App\Models\Event;
use App\Models\EventTimeSlot;
use App\Models\Registration;
use App\Models\User;
use App\Services\Automation\AudienceResolver;
use App\Services\WorkloadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event as EventFacade;
use Illuminate\Support\Facades\Exceptions;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_professeur_can_self_register_to_an_event_in_their_domain(): void
    {
        $domain = Domain::create(['name' => 'Technique']);
        $professeur = User::factory()->create(['domain_id' => $domain->id]);
        $event = Event::factory()->forDomain($domain)->create(['registration_open' => true]);

        $response = $this->actingAs($professeur)
            ->post(route('professeur.registrations.store', $event));

        $response->assertRedirect();
        $this->assertDatabaseHas('registrations', [
            'user_id' => $professeur->id,
            'event_id' => $event->id,
            'status' => 'active',
            'registered_by' => 'self',
        ]);
    }

    public function test_professeur_cannot_register_to_an_event_outside_their_domain(): void
    {
        $technique = Domain::create(['name' => 'Technique']);
        $economique = Domain::create(['name' => 'Économique']);

        $professeur = User::factory()->create(['domain_id' => $technique->id]);
        $event = Event::factory()->forDomain($economique)->create();

        $response = $this->actingAs($professeur)
            ->post(route('professeur.registrations.store', $event));

        $response->assertForbidden();
        $this->assertDatabaseMissing('registrations', ['user_id' => $professeur->id, 'event_id' => $event->id]);
    }

    public function test_professeur_cannot_register_when_registrations_are_closed(): void
    {
        $domain = Domain::create(['name' => 'Technique']);
        $professeur = User::factory()->create(['domain_id' => $domain->id]);
        $event = Event::factory()->forDomain($domain)->create(['registration_open' => false]);

        $response = $this->actingAs($professeur)
            ->post(route('professeur.registrations.store', $event));

        $response->assertSessionHasErrors('registration');
    }

    /**
     * Regression : un professeur deja inscrit a un evenement doit pouvoir
     * s'inscrire a d'autres evenements (avec ou sans creneaux), et les pages
     * doivent continuer a lui proposer de le faire.
     */
    public function test_a_professeur_can_register_to_several_different_events(): void
    {
        [$professeur, $eventA] = $this->professeurAndEventWithSlots(0);
        $eventB = $this->eventWithSlots(0);
        $eventC = $this->eventWithSlots(2);
        $eventD = $this->eventWithSlots(2);

        $this->actingAs($professeur)
            ->post(route('professeur.registrations.store', $eventA))
            ->assertSessionHasNoErrors();

        // Apres une premiere inscription, les autres evenements restent proposes.
        $this->actingAs($professeur)->get(route('professeur.events.index'))
            ->assertOk()
            ->assertSee(route('professeur.registrations.store', $eventB), false)
            ->assertSee(route('professeur.events.show', $eventC), false);
        $this->actingAs($professeur)->get(route('professeur.events.show', $eventB))
            ->assertOk()
            ->assertSee(route('professeur.registrations.store', $eventB), false);

        $this->actingAs($professeur)
            ->post(route('professeur.registrations.store', $eventB))
            ->assertSessionHasNoErrors();
        $this->actingAs($professeur)
            ->post(route('professeur.registrations.store', $eventC), ['time_slot_ids' => [$eventC->timeSlots->first()->id]])
            ->assertSessionHasNoErrors();
        $this->actingAs($professeur)
            ->post(route('professeur.registrations.store', $eventD), ['full_day' => '1'])
            ->assertSessionHasNoErrors();

        $this->assertSame(4, Registration::where('user_id', $professeur->id)->where('status', 'active')->count());
        $this->assertSame(1 + 1 + 1 + 2, $this->eventsCountOf($professeur));
    }

    /**
     * Regression (version en production) : un refus depuis la liste "Mes
     * evenements" n'y affichait que le message generique, jamais sa raison.
     */
    public function test_the_events_list_shows_why_a_registration_was_refused(): void
    {
        [$professeur, $event] = $this->professeurAndEventWithSlots(0);
        // Inscriptions fermees entre l'affichage de la liste et le clic.
        $event->update(['registration_open' => false]);

        $this->actingAs($professeur)
            ->from(route('professeur.events.index'))
            ->followingRedirects()
            ->post(route('professeur.registrations.store', $event))
            ->assertOk()
            ->assertSee('Les inscriptions à cet évènement sont fermées.');
    }

    /**
     * Une automatisation en erreur -- ici "charge completee", declenchee
     * precisement par la 2e inscription d'un professeur qui doit en faire 2 --
     * ne doit jamais bloquer l'inscription : l'erreur est seulement consignee.
     */
    public function test_a_failing_automation_never_blocks_a_registration(): void
    {
        Exceptions::fake();

        $template = EmailTemplate::create(['name' => 'Charge complétée', 'subject' => 'Bravo', 'body' => 'Charge complétée.']);
        $automation = Automation::create([
            'name' => 'Charge complétée',
            'enabled' => true,
            'trigger_key' => AutomationTriggerType::WorkloadCompleted->value,
            'trigger_config' => null,
            'conditions' => null,
            'audience_type' => AutomationAudienceType::TriggeringProfessor->value,
            'audience_config' => null,
        ]);
        AutomationAction::create([
            'automation_id' => $automation->id,
            'type' => AutomationAction::TYPE_SEND_EMAIL,
            'config' => ['email_template_id' => $template->id],
            'position' => 0,
        ]);

        $this->mock(AudienceResolver::class, fn (MockInterface $mock) => $mock
            ->shouldReceive('resolve')->andThrow(new RuntimeException('Automatisation en panne')));

        [$professeur, $eventA] = $this->professeurAndEventWithSlots(0);
        $professeur->forceFill(['workload_input_type' => WorkloadInputType::Events, 'workload_events_override' => 2])->save();
        $eventB = $this->eventWithSlots(0);

        foreach ([$eventA, $eventB] as $event) {
            $this->actingAs($professeur)
                ->post(route('professeur.registrations.store', $event))
                ->assertSessionHasNoErrors()
                ->assertRedirect();
        }

        $this->assertSame(2, Registration::where('user_id', $professeur->id)->where('status', 'active')->count());
        Exceptions::assertReported(fn (RuntimeException $e) => $e->getMessage() === 'Automatisation en panne');
    }

    public function test_registering_to_an_event_with_time_slots_requires_choosing_at_least_one(): void
    {
        [$professeur, $event] = $this->professeurAndEventWithSlots(2);

        $response = $this->actingAs($professeur)
            ->post(route('professeur.registrations.store', $event));

        $response->assertSessionHasErrors('time_slot_ids');
        $this->assertDatabaseMissing('registrations', ['user_id' => $professeur->id, 'event_id' => $event->id]);
    }

    public function test_an_event_without_time_slots_counts_as_one_event(): void
    {
        [$professeur, $event] = $this->professeurAndEventWithSlots(0);

        $this->actingAs($professeur)
            ->post(route('professeur.registrations.store', $event))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $this->eventsCountOf($professeur));
    }

    public function test_each_chosen_time_slot_counts_as_one_event(): void
    {
        [$professeur, $event, $slots] = $this->professeurAndEventWithSlots(3);

        $this->actingAs($professeur)
            ->post(route('professeur.registrations.store', $event), ['time_slot_ids' => [$slots[0]->id, $slots[2]->id]])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        // Une seule inscription, rattachee aux deux creneaux choisis.
        $registration = Registration::where('user_id', $professeur->id)->where('event_id', $event->id)->sole();
        $this->assertEqualsCanonicalizing([$slots[0]->id, $slots[2]->id], $registration->timeSlots->pluck('id')->all());
        $this->assertSame(2, $this->eventsCountOf($professeur));
    }

    public function test_full_day_registers_to_every_time_slot(): void
    {
        [$professeur, $event, $slots] = $this->professeurAndEventWithSlots(3);

        $this->actingAs($professeur)
            ->post(route('professeur.registrations.store', $event), ['full_day' => '1'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $registration = Registration::where('user_id', $professeur->id)->where('event_id', $event->id)->sole();
        $this->assertEqualsCanonicalizing(collect($slots)->pluck('id')->all(), $registration->timeSlots->pluck('id')->all());
        $this->assertSame(3, $this->eventsCountOf($professeur));
    }

    public function test_full_day_button_is_offered_only_when_there_are_several_time_slots(): void
    {
        [$professeur, $eventWithSeveralSlots] = $this->professeurAndEventWithSlots(2);
        $eventWithOneSlot = Event::factory()->create(['event_date' => now()->addWeek(), 'registration_deadline' => now()->addDays(5)]);
        $eventWithOneSlot->timeSlots()->create([
            'starts_at' => $eventWithOneSlot->event_date->copy()->setTime(10, 0),
            'ends_at' => $eventWithOneSlot->event_date->copy()->setTime(12, 0),
        ]);

        $this->actingAs($professeur)->get(route('professeur.events.show', $eventWithSeveralSlots))
            ->assertOk()
            ->assertSee('toute la journée');

        $this->actingAs($professeur)->get(route('professeur.events.show', $eventWithOneSlot))
            ->assertOk()
            ->assertDontSee('toute la journée');
    }

    public function test_a_registered_professeur_can_add_time_slots_without_creating_a_second_registration(): void
    {
        EventFacade::fake([RegistrationCreated::class]);

        [$professeur, $event, $slots] = $this->professeurAndEventWithSlots(3);

        $this->actingAs($professeur)
            ->post(route('professeur.registrations.store', $event), ['time_slot_ids' => [$slots[0]->id]])
            ->assertSessionHasNoErrors();

        $this->actingAs($professeur)
            ->post(route('professeur.registrations.store', $event), ['time_slot_ids' => [$slots[1]->id]])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Registration::where('user_id', $professeur->id)->where('event_id', $event->id)->count());
        $this->assertSame(2, $this->eventsCountOf($professeur));
        // L'ajout d'un creneau n'est pas une nouvelle inscription : pas de
        // second mail "inscription" (RegistrationCreated).
        EventFacade::assertDispatchedTimes(RegistrationCreated::class, 1);

        // "Toute la journee" une fois deja inscrit : ajoute les creneaux restants.
        $this->actingAs($professeur)
            ->post(route('professeur.registrations.store', $event), ['full_day' => '1'])
            ->assertSessionHasNoErrors();

        $this->assertSame(3, $this->eventsCountOf($professeur));
    }

    public function test_registering_again_to_an_already_chosen_time_slot_is_rejected(): void
    {
        [$professeur, $event, $slots] = $this->professeurAndEventWithSlots(2);

        $this->actingAs($professeur)
            ->post(route('professeur.registrations.store', $event), ['time_slot_ids' => [$slots[0]->id]]);

        $this->actingAs($professeur)
            ->post(route('professeur.registrations.store', $event), ['time_slot_ids' => [$slots[0]->id]])
            ->assertSessionHasErrors('time_slot_ids');

        $this->assertSame(1, $this->eventsCountOf($professeur));
    }

    public function test_a_time_slot_of_another_event_is_rejected(): void
    {
        [$professeur, $event] = $this->professeurAndEventWithSlots(2);
        [, , $otherSlots] = $this->professeurAndEventWithSlots(1);

        $this->actingAs($professeur)
            ->post(route('professeur.registrations.store', $event), ['time_slot_ids' => [$otherSlots[0]->id]])
            ->assertSessionHasErrors('time_slot_ids');

        $this->assertDatabaseMissing('registrations', ['user_id' => $professeur->id, 'event_id' => $event->id]);
    }

    public function test_adding_the_time_slot_that_completes_the_workload_dispatches_workload_completed(): void
    {
        EventFacade::fake([WorkloadCompleted::class]);

        [$professeur, $event, $slots] = $this->professeurAndEventWithSlots(2);
        $professeur->update(['workload_input_type' => WorkloadInputType::Events, 'workload_events_override' => 2]);

        $this->actingAs($professeur)
            ->post(route('professeur.registrations.store', $event), ['time_slot_ids' => [$slots[0]->id]]);
        EventFacade::assertNotDispatched(WorkloadCompleted::class);

        $this->actingAs($professeur)
            ->post(route('professeur.registrations.store', $event), ['time_slot_ids' => [$slots[1]->id]]);
        EventFacade::assertDispatchedTimes(WorkloadCompleted::class, 1);
    }

    public function test_admin_can_register_a_professeur_to_several_time_slots(): void
    {
        [$professeur, $event, $slots] = $this->professeurAndEventWithSlots(3);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.registrations.store', [$event, $professeur]), ['time_slot_ids' => [$slots[0]->id, $slots[1]->id]])
            ->assertSessionHasNoErrors();

        $this->assertSame(2, $this->eventsCountOf($professeur));

        $this->actingAs($admin)
            ->post(route('admin.registrations.store', [$event, $professeur]), ['full_day' => '1'])
            ->assertSessionHasNoErrors();

        $this->assertSame(3, $this->eventsCountOf($professeur));
        $this->assertSame('admin', Registration::where('user_id', $professeur->id)->sole()->registered_by->value);
    }

    public function test_only_admin_can_remove_a_single_time_slot(): void
    {
        [$professeur, $event, $slots] = $this->professeurAndEventWithSlots(2);

        $this->actingAs($professeur)
            ->post(route('professeur.registrations.store', $event), ['full_day' => '1']);
        $registration = Registration::where('user_id', $professeur->id)->sole();

        $this->actingAs($professeur)
            ->delete(route('admin.registrations.time-slots.destroy', [$registration, $slots[0]]))
            ->assertForbidden();
        $this->assertSame(2, $this->eventsCountOf($professeur));

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->delete(route('admin.registrations.time-slots.destroy', [$registration, $slots[0]]))
            ->assertRedirect();

        $this->assertTrue($registration->fresh()->isActive());
        $this->assertSame([$slots[1]->id], $registration->fresh()->timeSlots->pluck('id')->all());
        $this->assertSame(1, $this->eventsCountOf($professeur));

        // Retirer le dernier creneau desinscrit completement le professeur.
        $this->actingAs($admin)
            ->delete(route('admin.registrations.time-slots.destroy', [$registration, $slots[1]]))
            ->assertRedirect();

        $this->assertSame('cancelled', $registration->fresh()->status->value);
        $this->assertSame(0, $this->eventsCountOf($professeur));
    }

    public function test_a_registration_whose_time_slots_were_all_deleted_still_counts_as_one_event(): void
    {
        [$professeur, $event, $slots] = $this->professeurAndEventWithSlots(2);

        $this->actingAs($professeur)
            ->post(route('professeur.registrations.store', $event), ['full_day' => '1']);
        $this->assertSame(2, $this->eventsCountOf($professeur));

        // L'admin supprime les creneaux de l'evenement (edition de l'evenement).
        $event->timeSlots()->delete();

        $this->assertSame(1, $this->eventsCountOf($professeur));
    }

    /**
     * Professeur + evenement (de son domaine, inscriptions ouvertes, date
     * dans l'annee academique en cours) proposant $slotsCount creneaux.
     *
     * @return array{0: User, 1: Event, 2: list<EventTimeSlot>}
     */
    private function professeurAndEventWithSlots(int $slotsCount): array
    {
        $domain = Domain::firstOrCreate(['name' => 'Technique']);
        $professeur = User::factory()->create(['domain_id' => $domain->id]);
        $event = $this->eventWithSlots($slotsCount);

        return [$professeur, $event, $event->timeSlots->all()];
    }

    /**
     * Evenement du domaine "Technique", inscriptions ouvertes, date dans
     * l'annee academique en cours, proposant $slotsCount creneaux.
     */
    private function eventWithSlots(int $slotsCount): Event
    {
        $domain = Domain::firstOrCreate(['name' => 'Technique']);
        $event = Event::factory()->forDomain($domain)->create([
            'registration_open' => true,
            'event_date' => now()->addWeek()->setTime(9, 0),
            'registration_deadline' => now()->addDays(5),
        ]);

        for ($i = 0; $i < $slotsCount; $i++) {
            $event->timeSlots()->create([
                'label' => 'Créneau '.($i + 1),
                'starts_at' => $event->event_date->copy()->setTime(10 + 2 * $i, 0),
                'ends_at' => $event->event_date->copy()->setTime(11 + 2 * $i, 0),
            ]);
        }

        return $event->load('timeSlots');
    }

    private function eventsCountOf(User $professeur): int
    {
        return app(WorkloadService::class)->summaryFor($professeur->fresh())['events_count'];
    }

    public function test_only_admin_can_cancel_a_registration(): void
    {
        $domain = Domain::create(['name' => 'Technique']);
        $professeur = User::factory()->create(['domain_id' => $domain->id]);
        $autreProfesseur = User::factory()->create(['domain_id' => $domain->id]);
        $event = Event::factory()->forDomain($domain)->create();

        $registration = Registration::create([
            'user_id' => $professeur->id,
            'event_id' => $event->id,
            'status' => 'active',
            'registered_by' => 'self',
        ]);

        // Un autre professeur (non admin) ne peut pas desinscrire quelqu'un :
        // aucune route de desinscription n'existe cote professeur.
        $this->actingAs($autreProfesseur)
            ->delete(route('admin.registrations.destroy', $registration))
            ->assertForbidden();

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->delete(route('admin.registrations.destroy', $registration))
            ->assertRedirect();

        $this->assertSame('cancelled', $registration->fresh()->status->value);
    }
}
