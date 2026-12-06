<?php

namespace Tests\Feature;

use App\Models\Domain;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pages d'erreur HTTP (voir resources/views/errors/minimal.blade.php) :
 * c'etait auparavant la page brute du framework, en anglais ("403 | THIS
 * ACTION IS UNAUTHORIZED."), sans aucun lien pour revenir dans l'application.
 */
class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_professeur_on_an_admin_page_gets_a_french_403_with_a_way_back(): void
    {
        $professeur = User::factory()->create();

        $this->actingAs($professeur)->get(route('admin.dashboard.index'))
            ->assertForbidden()
            ->assertSee('Accès refusé')
            ->assertSee('Réservé aux administrateurs.')
            ->assertSee("Retour à l'accueil", false)
            ->assertDontSee('THIS ACTION IS UNAUTHORIZED', false);
    }

    public function test_a_policy_refusal_shows_the_french_default_message(): void
    {
        $technique = Domain::create(['name' => 'Technique']);
        $economique = Domain::create(['name' => 'Économique']);
        $professeur = User::factory()->create(['domain_id' => $technique->id]);
        $event = Event::factory()->forDomain($economique)->create();

        $this->actingAs($professeur)->get(route('professeur.events.show', $event))
            ->assertForbidden()
            ->assertSee("Vous n'avez pas l'autorisation d'accéder à cette page.")
            ->assertDontSee('This action is unauthorized.');
    }

    public function test_a_missing_page_shows_a_french_404_without_technical_details(): void
    {
        $professeur = User::factory()->create();

        $this->actingAs($professeur)->get(route('professeur.events.show', 999999))
            ->assertNotFound()
            ->assertSee('Page introuvable')
            ->assertSee("Retour à l'accueil", false)
            ->assertDontSee('No query results')
            ->assertDontSee('App\\Models\\Event', false);
    }
}
