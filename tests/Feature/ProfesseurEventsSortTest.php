<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Couvre le tri de la liste "Mes evenements" cote professeur (voir
 * Professeur\EventController::index()), ajoute pour repondre a la demande de
 * pouvoir trier les evenements (jusque-la fige sur "date croissante").
 */
class ProfesseurEventsSortTest extends TestCase
{
    use RefreshDatabase;

    public function test_events_are_sorted_by_soonest_date_by_default(): void
    {
        $professeur = User::factory()->create();
        $soon = Event::factory()->create(['name' => 'Bientot', 'event_date' => now()->addDays(2)]);
        $later = Event::factory()->create(['name' => 'Plus tard', 'event_date' => now()->addDays(20)]);

        $response = $this->actingAs($professeur)->get(route('professeur.events.index'));

        $response->assertOk();
        $names = $response->viewData('events')->pluck('name')->all();
        $this->assertSame([$soon->name, $later->name], $names);
    }

    /**
     * Regression : en tri par date croissante (le tri par defaut), la liste
     * commencait par les evenements passes les plus anciens. Ils sont
     * desormais en bas de liste, du plus recent au plus ancien, sous un
     * intertitre ; un evenement du jour reste parmi les evenements a venir.
     */
    public function test_upcoming_events_come_first_and_past_events_last_by_default(): void
    {
        $professeur = User::factory()->create();
        $longAgo = Event::factory()->create(['name' => 'Il y a longtemps', 'event_date' => now()->subMonths(3)]);
        $lastWeek = Event::factory()->create(['name' => 'La semaine passee', 'event_date' => now()->subWeek()]);
        $later = Event::factory()->create(['name' => 'Plus tard', 'event_date' => now()->addDays(20)]);
        $soon = Event::factory()->create(['name' => 'Bientot', 'event_date' => now()->addDays(2)]);
        $today = Event::factory()->create(['name' => "Aujourd'hui", 'event_date' => now()->startOfDay()->addMinute()]);

        $response = $this->actingAs($professeur)->get(route('professeur.events.index'));

        $response->assertOk();
        $this->assertSame(
            [$today->name, $soon->name, $later->name, $lastWeek->name, $longAgo->name],
            $response->viewData('events')->pluck('name')->all()
        );
        $response->assertViewHas('firstPastIndex', 3);
        $response->assertSeeInOrder([$later->name, 'Évènements passés', $lastWeek->name]);
    }

    public function test_past_events_stay_last_when_sorting_by_date_descending(): void
    {
        $professeur = User::factory()->create();
        $past = Event::factory()->create(['name' => 'Passe', 'event_date' => now()->subWeek()]);
        $soon = Event::factory()->create(['name' => 'Bientot', 'event_date' => now()->addDays(2)]);
        $later = Event::factory()->create(['name' => 'Plus tard', 'event_date' => now()->addDays(20)]);

        $response = $this->actingAs($professeur)->get(route('professeur.events.index', ['tri' => 'date', 'direction' => 'desc']));

        $this->assertSame([$later->name, $soon->name, $past->name], $response->viewData('events')->pluck('name')->all());
    }

    public function test_no_past_events_heading_without_past_events_or_with_another_sort(): void
    {
        $professeur = User::factory()->create();
        Event::factory()->create(['name' => 'Bientot', 'event_date' => now()->addDays(2)]);

        $this->actingAs($professeur)->get(route('professeur.events.index'))
            ->assertViewHas('firstPastIndex', null)
            ->assertDontSee('Évènements passés');

        Event::factory()->create(['name' => 'Passe', 'event_date' => now()->subWeek()]);

        $this->actingAs($professeur)->get(route('professeur.events.index', ['tri' => 'nom', 'direction' => 'asc']))
            ->assertViewHas('firstPastIndex', null)
            ->assertDontSee('Évènements passés');
    }

    public function test_events_can_be_sorted_by_name(): void
    {
        $professeur = User::factory()->create();
        Event::factory()->create(['name' => 'Zeta']);
        Event::factory()->create(['name' => 'Alpha']);

        $response = $this->actingAs($professeur)->get(route('professeur.events.index', ['tri' => 'nom', 'direction' => 'asc']));

        $response->assertOk();
        $names = $response->viewData('events')->pluck('name')->all();
        $this->assertSame(['Alpha', 'Zeta'], $names);
    }

    public function test_an_unknown_sort_column_falls_back_to_the_default(): void
    {
        $professeur = User::factory()->create();
        Event::factory()->create();

        $response = $this->actingAs($professeur)->get(route('professeur.events.index', ['tri' => 'not-a-real-column']));

        $response->assertOk();
        $response->assertViewHas('sort', 'date');
        $response->assertViewHas('direction', 'asc');
    }
}
