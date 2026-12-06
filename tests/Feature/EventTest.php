<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use App\Services\RegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Couvre le nombre maximum d'inscriptions facultatif d'un evenement (voir
 * App\Models\Event::isFull()) : plafond impose au max_profs de chaque stand
 * (voir App\Http\Requests\Admin\StoreEventStandRequest/UpdateEventStandRequest)
 * et tag "Complet" une fois le plafond atteint.
 */
class EventTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_set_a_max_registrations_when_creating_an_event(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('admin.evenements.store'), [
            'name' => 'Portes ouvertes',
            'address' => 'Site de Namur',
            'event_date' => '2026-11-12 09:00',
            'max_registrations' => 20,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('events', ['name' => 'Portes ouvertes', 'max_registrations' => 20]);
    }

    public function test_stand_max_profs_cannot_exceed_the_event_max_registrations(): void
    {
        $admin = User::factory()->admin()->create();
        $event = Event::factory()->create(['max_registrations' => 5]);

        $response = $this->actingAs($admin)->post(route('admin.evenements.stands.store', $event), [
            'name' => 'Stand robotique',
            'max_profs' => 6,
        ]);

        $response->assertSessionHasErrors('max_profs');
        $this->assertDatabaseMissing('event_stands', ['name' => 'Stand robotique']);
    }

    public function test_stand_max_profs_within_the_event_limit_is_accepted(): void
    {
        $admin = User::factory()->admin()->create();
        $event = Event::factory()->create(['max_registrations' => 5]);

        $response = $this->actingAs($admin)->post(route('admin.evenements.stands.store', $event), [
            'name' => 'Stand robotique',
            'max_profs' => 5,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('event_stands', ['name' => 'Stand robotique', 'max_profs' => 5]);
    }

    public function test_event_max_registrations_cannot_be_lowered_below_an_existing_stand_max_profs(): void
    {
        $admin = User::factory()->admin()->create();
        $event = Event::factory()->create(['max_registrations' => 10]);
        $stand = $event->stands()->create(['name' => 'Stand info', 'max_profs' => 8]);

        // Le formulaire d'edition d'evenement soumet desormais aussi ses
        // stands existants (voir events/_form.blade.php) : la contrainte doit
        // etre verifiee sur cette valeur soumise, pas sur la base.
        $response = $this->actingAs($admin)->put(route('admin.evenements.update', $event), [
            'name' => $event->name,
            'address' => $event->address,
            'event_date' => $event->event_date->format('Y-m-d\TH:i'),
            'max_registrations' => 5,
            'stands' => [
                ['id' => $stand->id, 'name' => $stand->name, 'max_profs' => 8],
            ],
        ]);

        $response->assertSessionHasErrors('max_registrations');
        $this->assertSame(10, $event->fresh()->max_registrations);
    }

    public function test_stands_can_be_managed_inline_when_creating_an_event(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('admin.evenements.store'), [
            'name' => 'Portes ouvertes',
            'address' => 'Site de Namur',
            'event_date' => '2026-11-12 09:00',
            'stands' => [
                ['name' => 'Stand robotique', 'max_profs' => 4],
                ['name' => 'Stand informatique'],
            ],
        ]);

        $response->assertRedirect();
        $event = Event::where('name', 'Portes ouvertes')->firstOrFail();
        $this->assertSame(2, $event->stands()->count());
        $this->assertDatabaseHas('event_stands', ['name' => 'Stand robotique', 'max_profs' => 4, 'open_to_all' => true]);
    }

    public function test_editing_an_event_can_remove_a_stand_by_omitting_it(): void
    {
        $admin = User::factory()->admin()->create();
        $event = Event::factory()->create();
        $keptStand = $event->stands()->create(['name' => 'Stand a garder']);
        $event->stands()->create(['name' => 'Stand a retirer']);

        $response = $this->actingAs($admin)->put(route('admin.evenements.update', $event), [
            'name' => $event->name,
            'address' => $event->address,
            'event_date' => $event->event_date->format('Y-m-d\TH:i'),
            'stands' => [
                ['id' => $keptStand->id, 'name' => 'Stand a garder'],
            ],
        ]);

        $response->assertRedirect();
        $this->assertSame(1, $event->fresh()->stands()->count());
        $this->assertDatabaseHas('event_stands', ['id' => $keptStand->id, 'name' => 'Stand a garder']);
        $this->assertDatabaseMissing('event_stands', ['name' => 'Stand a retirer']);
    }

    public function test_editing_an_event_inline_does_not_erase_a_stand_eligibility_set_from_its_dedicated_page(): void
    {
        $admin = User::factory()->admin()->create();
        $event = Event::factory()->create();
        $domain = \App\Models\Domain::create(['name' => 'Technique']);
        $stand = $event->stands()->create(['name' => 'Stand robotique', 'open_to_all' => false]);
        $stand->domains()->sync([$domain->id]);

        // Le formulaire d'evenement ne propose pas les cases domaines/sections
        // par stand : les rééditer ici ne doit pas effacer ce qui a ete
        // configure depuis la page dediee du stand (voir EventStandService::syncStands()).
        $this->actingAs($admin)->put(route('admin.evenements.update', $event), [
            'name' => $event->name,
            'address' => $event->address,
            'event_date' => $event->event_date->format('Y-m-d\TH:i'),
            'stands' => [
                ['id' => $stand->id, 'name' => 'Stand robotique (renommé)'],
            ],
        ]);

        $stand->refresh();
        $this->assertSame('Stand robotique (renommé)', $stand->name);
        $this->assertFalse($stand->open_to_all);
        $this->assertTrue($stand->domains->contains('id', $domain->id));
    }

    public function test_event_is_marked_complet_once_max_registrations_is_reached(): void
    {
        $event = Event::factory()->create(['max_registrations' => 1]);
        $professeur = User::factory()->create();

        $this->assertFalse($event->fresh()->isFull());

        app(RegistrationService::class)->registerByAdmin($professeur, $event);

        $this->assertTrue($event->fresh()->isFull());
    }

    public function test_time_slots_can_be_created_inline_and_their_date_always_follows_the_event_date(): void
    {
        $admin = User::factory()->admin()->create();
        $event = Event::factory()->create(['event_date' => '2026-11-12 09:00:00']);

        // Le formulaire (voir events/_form.blade.php) ne soumet que des heures
        // pour les creneaux, jamais de date : la date est toujours deduite de
        // celle de l'evenement, y compris quand cette derniere change.
        $this->actingAs($admin)->put(route('admin.evenements.update', $event), [
            'name' => $event->name,
            'address' => $event->address,
            'event_date' => '2026-12-20 09:00',
            'time_slots' => [
                ['starts_at' => '10:00', 'ends_at' => '12:00'],
            ],
        ]);

        $slot = $event->fresh()->timeSlots()->first();

        $this->assertNotNull($slot);
        $this->assertSame('2026-12-20', $slot->starts_at->format('Y-m-d'));
        $this->assertSame('10:00', $slot->starts_at->format('H:i'));
    }

    public function test_a_time_slot_ending_before_it_starts_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $event = Event::factory()->create(['event_date' => '2026-11-12 09:00:00']);

        $response = $this->actingAs($admin)->put(route('admin.evenements.update', $event), [
            'name' => $event->name,
            'address' => $event->address,
            'event_date' => '2026-11-12 09:00',
            'time_slots' => [
                ['starts_at' => '12:00', 'ends_at' => '10:00'],
            ],
        ]);

        $response->assertSessionHasErrors('time_slots.0.ends_at');
        $this->assertSame(0, $event->fresh()->timeSlots()->count());
    }

    public function test_editing_an_event_can_remove_a_time_slot_by_omitting_it(): void
    {
        $admin = User::factory()->admin()->create();
        $event = Event::factory()->create();
        $event->timeSlots()->create(['starts_at' => $event->event_date->copy()->setTime(10, 0), 'ends_at' => $event->event_date->copy()->setTime(12, 0)]);

        $this->actingAs($admin)->put(route('admin.evenements.update', $event), [
            'name' => $event->name,
            'address' => $event->address,
            'event_date' => $event->event_date->format('Y-m-d\TH:i'),
            'time_slots' => [],
        ]);

        $this->assertSame(0, $event->fresh()->timeSlots()->count());
    }
}
