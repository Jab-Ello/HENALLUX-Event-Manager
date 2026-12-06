<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Services\RegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Limites de l'inscription d'un professeur par lui-meme, relevees en se
 * mettant a la place d'un professeur (presentes aussi en production) :
 *  - un evenement complet (max_registrations atteint) acceptait encore des
 *    inscriptions (voir RegistrationService::ensureEventHasRoom()) ;
 *  - un evenement deja commence, sans date limite, restait ouvert : un
 *    professeur pouvait s'y inscrire apres coup et le voir compter dans sa
 *    charge (voir Event::registrationsCurrentlyOpen()).
 * L'administrateur garde la main dans les deux cas (inscription manuelle).
 */
class RegistrationLimitsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Evenement ouvert a tous, deja rempli par d'autres professeurs (inscrits
     * par l'administrateur, qui n'est pas limite par la capacite).
     */
    private function fullEvent(int $max = 2): Event
    {
        $event = Event::factory()->create(['max_registrations' => $max]);

        foreach (User::factory()->count($max)->create() as $other) {
            app(RegistrationService::class)->registerByAdmin($other, $event);
        }

        return $event->fresh();
    }

    private function pastEventWithoutDeadline(): Event
    {
        return Event::factory()->create([
            'event_date' => now()->subDays(3)->setTime(9, 0),
            'registration_open' => true,
            'registration_deadline' => null,
        ]);
    }

    /**
     * Partie de l'URL d'inscription commune aux deux variantes du formulaire
     * ("http" en local, "https" + substr(...) sinon -- voir les vues).
     */
    private function registerUrl(Event $event): string
    {
        return substr(route('professeur.registrations.store', $event), 4);
    }

    public function test_a_professeur_cannot_register_to_a_full_event(): void
    {
        $event = $this->fullEvent();
        $professeur = User::factory()->create();

        $this->actingAs($professeur)
            ->post(route('professeur.registrations.store', $event))
            ->assertSessionHasErrors(['registration' => 'Cet évènement est complet.']);

        $this->assertDatabaseMissing('registrations', ['user_id' => $professeur->id, 'event_id' => $event->id]);
        $this->assertSame(2, $event->activeRegistrations()->count());
    }

    public function test_the_last_place_can_still_be_taken(): void
    {
        $event = Event::factory()->create(['max_registrations' => 1]);
        $professeur = User::factory()->create();

        $this->actingAs($professeur)
            ->post(route('professeur.registrations.store', $event))
            ->assertSessionHasNoErrors();

        $this->assertTrue($event->fresh()->isFull());
    }

    public function test_a_cancelled_registration_cannot_be_reactivated_on_a_full_event(): void
    {
        $event = Event::factory()->create(['max_registrations' => 1]);
        $admin = User::factory()->admin()->create();
        $professeur = User::factory()->create();

        $registration = app(RegistrationService::class)->registerByAdmin($professeur, $event);
        app(RegistrationService::class)->cancel($registration, $admin);
        app(RegistrationService::class)->registerByAdmin(User::factory()->create(), $event);

        $this->actingAs($professeur)
            ->post(route('professeur.registrations.store', $event))
            ->assertSessionHasErrors(['registration' => 'Cet évènement est complet.']);

        $this->assertSame('cancelled', $registration->fresh()->status->value);
    }

    public function test_a_registered_professeur_keeps_their_place_and_can_add_slots_to_a_full_event(): void
    {
        $event = Event::factory()->create([
            'max_registrations' => 1,
            'event_date' => now()->addWeek()->setTime(9, 0),
            'registration_deadline' => null,
        ]);
        $morning = $event->timeSlots()->create(['label' => 'Matin', 'starts_at' => $event->event_date->copy()->setTime(9, 0), 'ends_at' => $event->event_date->copy()->setTime(12, 0)]);
        $afternoon = $event->timeSlots()->create(['label' => 'Après-midi', 'starts_at' => $event->event_date->copy()->setTime(13, 0), 'ends_at' => $event->event_date->copy()->setTime(17, 0)]);
        $professeur = User::factory()->create();

        $this->actingAs($professeur)
            ->post(route('professeur.registrations.store', $event), ['time_slot_ids' => [$morning->id]])
            ->assertSessionHasNoErrors();
        $this->assertTrue($event->fresh()->isFull());

        $this->actingAs($professeur)
            ->post(route('professeur.registrations.store', $event), ['time_slot_ids' => [$afternoon->id]])
            ->assertSessionHasNoErrors();

        $registration = Registration::query()->where('user_id', $professeur->id)->where('event_id', $event->id)->first();
        $this->assertSame(2, $registration->timeSlots()->count());
    }

    public function test_an_admin_can_still_register_a_professeur_to_a_full_event(): void
    {
        $event = $this->fullEvent();
        $admin = User::factory()->admin()->create();
        $professeur = User::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.registrations.store', [$event, $professeur]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('registrations', ['user_id' => $professeur->id, 'event_id' => $event->id, 'status' => 'active']);
    }

    public function test_a_professeur_cannot_register_to_a_past_event_without_deadline(): void
    {
        $event = $this->pastEventWithoutDeadline();
        $professeur = User::factory()->create();

        $this->actingAs($professeur)
            ->post(route('professeur.registrations.store', $event))
            ->assertSessionHasErrors(['registration' => 'Les inscriptions à cet évènement sont fermées.']);

        $this->assertDatabaseMissing('registrations', ['user_id' => $professeur->id, 'event_id' => $event->id]);
    }

    public function test_registrations_close_when_the_event_starts(): void
    {
        $event = Event::factory()->create([
            'event_date' => now()->addHour(),
            'registration_open' => true,
            'registration_deadline' => null,
        ]);

        $this->assertTrue($event->registrationsCurrentlyOpen());

        $this->travel(2)->hours();

        $this->assertFalse($event->fresh()->registrationsCurrentlyOpen());
    }

    public function test_an_admin_can_still_register_a_professeur_after_the_event(): void
    {
        $event = $this->pastEventWithoutDeadline();
        $admin = User::factory()->admin()->create();
        $professeur = User::factory()->create();

        $this->actingAs($admin)
            ->post(route('admin.registrations.store', [$event, $professeur]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('registrations', ['user_id' => $professeur->id, 'event_id' => $event->id, 'status' => 'active']);
    }

    public function test_the_double_registration_message_is_addressed_to_the_professeur(): void
    {
        $event = Event::factory()->create();
        $professeur = User::factory()->create();

        $this->actingAs($professeur)
            ->post(route('professeur.registrations.store', $event))
            ->assertSessionHasNoErrors();

        $this->actingAs($professeur)
            ->post(route('professeur.registrations.store', $event))
            ->assertSessionHasErrors(['registration' => 'Vous êtes déjà inscrit(e) à cet évènement.']);
    }

    public function test_the_admin_keeps_the_third_person_double_registration_message(): void
    {
        $event = Event::factory()->create();
        $admin = User::factory()->admin()->create();
        $professeur = User::factory()->create();
        app(RegistrationService::class)->registerByAdmin($professeur, $event);

        $this->actingAs($admin)
            ->post(route('admin.registrations.store', [$event, $professeur]))
            ->assertSessionHasErrors(['registration' => 'Ce professeur est déjà inscrit à cet évènement.']);
    }

    public function test_the_events_list_shows_a_full_event_as_complet_without_a_register_button(): void
    {
        $full = $this->fullEvent();
        $open = Event::factory()->create();
        $professeur = User::factory()->create();

        $this->actingAs($professeur)->get(route('professeur.events.index'))
            ->assertOk()
            ->assertSee('<span class="badge badge-danger">Complet</span>', false)
            ->assertDontSee($this->registerUrl($full), false)
            ->assertSee($this->registerUrl($open), false);
    }

    public function test_the_event_page_tells_a_professeur_that_a_full_event_is_complet(): void
    {
        $event = $this->fullEvent();
        $professeur = User::factory()->create();

        $this->actingAs($professeur)->get(route('professeur.events.show', $event))
            ->assertOk()
            ->assertSee("Cet évènement est complet : il n'est plus possible de s'y inscrire.")
            ->assertSee('Complet (2 inscrits)')
            ->assertDontSee($this->registerUrl($event), false);
    }

    public function test_the_event_page_shows_the_remaining_places(): void
    {
        $event = Event::factory()->create(['max_registrations' => 5]);
        app(RegistrationService::class)->registerByAdmin(User::factory()->create(), $event);

        $this->actingAs(User::factory()->create())->get(route('professeur.events.show', $event))
            ->assertOk()
            ->assertSee('4 places restantes sur 5');
    }

    public function test_a_past_event_is_shown_as_closed_without_a_register_button(): void
    {
        $event = $this->pastEventWithoutDeadline();
        $professeur = User::factory()->create();

        $this->actingAs($professeur)->get(route('professeur.events.index'))
            ->assertOk()
            ->assertSee('Inscriptions fermées')
            ->assertDontSee($this->registerUrl($event), false);

        $this->actingAs($professeur)->get(route('professeur.events.show', $event))
            ->assertOk()
            ->assertSee('Les inscriptions sont fermées pour cet évènement.')
            ->assertDontSee($this->registerUrl($event), false);
    }

    /**
     * Regression : un nombre refuse (ex: negatif) affichait seulement "Merci
     * de corriger l'erreur ci-dessous", sans aucune erreur sous le champ.
     */
    public function test_an_invalid_attendance_count_shows_the_reason_under_the_field(): void
    {
        $event = $this->pastEventWithoutDeadline();
        $professeur = User::factory()->create();
        $registration = app(RegistrationService::class)->registerByAdmin($professeur, $event);

        $this->actingAs($professeur)
            ->from(route('professeur.events.show', $event))
            ->followingRedirects()
            ->put(route('professeur.registrations.attendance', $registration), ['attendance_count' => -5])
            ->assertOk()
            ->assertSee('<p class="error">Le champ nombre de personnes rencontrées doit être supérieur ou égal à 0.</p>', false);

        $this->assertNull($registration->fresh()->attendance_count);
    }
}
