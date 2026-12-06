<?php

namespace Tests\Feature;

use App\Enums\RegistrationStatus;
use App\Models\Domain;
use App\Models\Event;
use App\Models\User;
use App\Services\RegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Affectation de professeurs aux stands depuis la fiche admin d'un evenement :
 * bouton "+" a cote du stand (EventStandController::assignProfesseur) et
 * bouton "x" a cote du nom du professeur (EventStandController::removeProfesseur).
 * Regles : voir RegistrationService::assignStand() / removeFromStand().
 */
class EventStandAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private function registeredProfesseur(Event $event, array $attributes = [], ?int $standId = null): User
    {
        $professeur = User::factory()->create($attributes);
        app(RegistrationService::class)->registerByAdmin($professeur, $event, [], $standId);

        return $professeur;
    }

    public function test_admin_assigns_a_registered_professeur_to_a_stand(): void
    {
        $admin = User::factory()->admin()->create();
        $event = Event::factory()->create();
        $stand = $event->stands()->create(['name' => 'Stand info', 'open_to_all' => true]);
        $professeur = $this->registeredProfesseur($event);

        $this->actingAs($admin)
            ->from(route('admin.evenements.show', $event))
            ->post(route('admin.evenements.stands.professeurs.store', [$event, $stand]), ['user_id' => $professeur->id])
            ->assertRedirect(route('admin.evenements.show', $event))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('registrations', [
            'event_id' => $event->id,
            'user_id' => $professeur->id,
            'event_stand_id' => $stand->id,
        ]);

        // Le professeur apparait sous le stand, avec son bouton "x".
        $this->actingAs($admin)->get(route('admin.evenements.show', $event))
            ->assertOk()
            ->assertSee(substr(route('admin.evenements.stands.professeurs.destroy', [$event, $stand, $professeur]), 4), false);
    }

    public function test_assigning_a_professeur_who_holds_another_stand_moves_them(): void
    {
        $admin = User::factory()->admin()->create();
        $event = Event::factory()->create();
        $standA = $event->stands()->create(['name' => 'Stand A', 'open_to_all' => true]);
        $standB = $event->stands()->create(['name' => 'Stand B', 'open_to_all' => true]);
        $professeur = $this->registeredProfesseur($event, [], $standA->id);

        $this->actingAs($admin)
            ->post(route('admin.evenements.stands.professeurs.store', [$event, $standB]), ['user_id' => $professeur->id])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', fn (string $status) => str_contains($status, 'déplacé(e) du stand « Stand A » vers « Stand B »'));

        $this->assertSame(0, $standA->activeRegistrations()->count());
        $this->assertSame(1, $standB->activeRegistrations()->count());
    }

    public function test_only_professeurs_registered_to_the_event_can_be_assigned(): void
    {
        $admin = User::factory()->admin()->create();
        $event = Event::factory()->create();
        $stand = $event->stands()->create(['name' => 'Stand info', 'open_to_all' => true]);
        $notRegistered = User::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.evenements.stands.professeurs.store', [$event, $stand]), ['user_id' => $notRegistered->id])
            ->assertSessionHasErrors('stand_assignment');

        $this->actingAs($admin)
            ->post(route('admin.evenements.stands.professeurs.store', [$event, $stand]), [])
            ->assertSessionHasErrors('user_id');

        $this->assertDatabaseMissing('registrations', ['user_id' => $notRegistered->id]);
    }

    public function test_a_full_stand_refuses_another_professeur(): void
    {
        $admin = User::factory()->admin()->create();
        $event = Event::factory()->create();
        $stand = $event->stands()->create(['name' => 'Stand info', 'open_to_all' => true, 'max_profs' => 1]);
        $this->registeredProfesseur($event, [], $stand->id);
        $second = $this->registeredProfesseur($event);

        $this->actingAs($admin)
            ->post(route('admin.evenements.stands.professeurs.store', [$event, $stand]), ['user_id' => $second->id])
            ->assertSessionHasErrors('stand_assignment');

        $this->assertSame(1, $stand->activeRegistrations()->count());
    }

    public function test_a_professeur_outside_the_stand_domains_cannot_be_assigned(): void
    {
        $admin = User::factory()->admin()->create();
        $technique = Domain::create(['name' => 'Technique']);
        $economique = Domain::create(['name' => 'Economique']);
        $event = Event::factory()->create();
        $stand = $event->stands()->create(['name' => 'Stand robotique', 'open_to_all' => false]);
        $stand->domains()->attach($technique->id);
        $professeur = $this->registeredProfesseur($event, ['domain_id' => $economique->id]);

        $this->actingAs($admin)
            ->post(route('admin.evenements.stands.professeurs.store', [$event, $stand]), ['user_id' => $professeur->id])
            ->assertSessionHasErrors('stand_assignment');

        $this->assertDatabaseHas('registrations', ['user_id' => $professeur->id, 'event_stand_id' => null]);
    }

    public function test_the_event_page_offers_registered_professeurs_and_greys_out_ineligible_ones(): void
    {
        $admin = User::factory()->admin()->create();
        $technique = Domain::create(['name' => 'Technique']);
        $economique = Domain::create(['name' => 'Economique']);
        $event = Event::factory()->create();
        $stand = $event->stands()->create(['name' => 'Stand robotique', 'open_to_all' => false]);
        $stand->domains()->attach($technique->id);
        $eligible = $this->registeredProfesseur($event, ['first_name' => 'Alice', 'last_name' => 'Martin', 'domain_id' => $technique->id]);
        $ineligible = $this->registeredProfesseur($event, ['first_name' => 'Bruno', 'last_name' => 'Petit', 'domain_id' => $economique->id]);

        $html = $this->actingAs($admin)->get(route('admin.evenements.show', $event))
            ->assertOk()
            ->assertSee(substr(route('admin.evenements.stands.professeurs.store', [$event, $stand]), 4), false)
            ->getContent();

        $this->assertMatchesRegularExpression('/<option value="'.$eligible->id.'"\s*>Alice Martin<\/option>/', $html);
        $this->assertMatchesRegularExpression('/<option value="'.$ineligible->id.'"\s+disabled>Bruno Petit \(non éligible\)<\/option>/', $html);
    }

    public function test_removing_a_professeur_from_a_stand_keeps_their_registration(): void
    {
        $admin = User::factory()->admin()->create();
        $event = Event::factory()->create();
        $stand = $event->stands()->create(['name' => 'Stand info', 'open_to_all' => true]);
        $professeur = $this->registeredProfesseur($event, [], $stand->id);

        $this->actingAs($admin)
            ->delete(route('admin.evenements.stands.professeurs.destroy', [$event, $stand, $professeur]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('registrations', [
            'event_id' => $event->id,
            'user_id' => $professeur->id,
            'event_stand_id' => null,
            'status' => RegistrationStatus::Active->value,
        ]);
    }

    public function test_professeurs_cannot_assign_stands(): void
    {
        $event = Event::factory()->create();
        $stand = $event->stands()->create(['name' => 'Stand info', 'open_to_all' => true]);
        $professeur = $this->registeredProfesseur($event);

        $this->actingAs($professeur)
            ->post(route('admin.evenements.stands.professeurs.store', [$event, $stand]), ['user_id' => $professeur->id])
            ->assertForbidden();

        $this->assertDatabaseHas('registrations', ['user_id' => $professeur->id, 'event_stand_id' => null]);
    }

    public function test_a_stand_of_another_event_is_not_found(): void
    {
        $admin = User::factory()->admin()->create();
        $event = Event::factory()->create();
        $otherStand = Event::factory()->create()->stands()->create(['name' => 'Stand ailleurs', 'open_to_all' => true]);
        $professeur = $this->registeredProfesseur($event);

        $this->actingAs($admin)
            ->post(route('admin.evenements.stands.professeurs.store', [$event, $otherStand]), ['user_id' => $professeur->id])
            ->assertNotFound();
    }

    /**
     * Regression : un "s" parasite s'affichait devant le bouton "Enregistrer",
     * et un long texte d'aide inutile sous les horaires du stand.
     */
    public function test_the_stand_edit_page_has_no_stray_character_nor_removed_hint(): void
    {
        $admin = User::factory()->admin()->create();
        $event = Event::factory()->create();
        $stand = $event->stands()->create(['name' => 'Stand info', 'open_to_all' => true]);

        $response = $this->actingAs($admin)->get(route('admin.evenements.stands.edit', [$event, $stand]))
            ->assertOk()
            ->assertDontSee("Permet d'indiquer que ce stand", false);

        $this->assertDoesNotMatchRegularExpression('/class="actions">\s*s\s*<button/', $response->getContent());
    }
}
