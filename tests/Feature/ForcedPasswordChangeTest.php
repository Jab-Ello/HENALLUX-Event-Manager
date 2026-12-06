<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Couvre App\Http\Middleware\EnsureUserHasChangedDefaultPassword : un compte
 * marqué "doit changer son mot de passe par défaut" (voir AdminUserSeeder,
 * seul cas d'usage actuel) est bloqué partout sauf sur "Mon profil" et la
 * déconnexion, jusqu'à ce qu'il définisse lui-même un nouveau mot de passe.
 */
class ForcedPasswordChangeTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_account_with_the_default_password_is_redirected_away_from_the_rest_of_the_app(): void
    {
        $admin = User::factory()->admin()->mustChangePassword()->create();

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertRedirect(route('profile.edit'));
    }

    public function test_the_profile_page_and_logout_stay_reachable(): void
    {
        $admin = User::factory()->admin()->mustChangePassword()->create();

        $this->actingAs($admin)->get(route('profile.edit'))->assertOk();
        $this->actingAs($admin)->post(route('logout'))->assertRedirect(route('login'));
    }

    public function test_setting_a_new_password_lifts_the_restriction(): void
    {
        $admin = User::factory()->admin()->mustChangePassword()->create();

        $response = $this->actingAs($admin)->put(route('profile.update'), [
            'first_name' => $admin->first_name,
            'last_name' => $admin->last_name,
            'current_password' => 'password',
            'password' => 'un-nouveau-mot-de-passe',
            'password_confirmation' => 'un-nouveau-mot-de-passe',
        ]);

        $response->assertRedirect();
        $this->assertFalse($admin->fresh()->must_change_password);
        // "dashboard" n'est qu'un aiguillage (voir DashboardController) : la
        // restriction levee, il redirige vers le tableau de bord admin plutot
        // que vers "Mon profil".
        $this->actingAs($admin->fresh())->get(route('dashboard'))->assertRedirect(route('admin.dashboard.index'));
    }

    public function test_a_regular_account_is_never_affected(): void
    {
        $professeur = User::factory()->create();

        $this->assertFalse($professeur->must_change_password);
        $this->actingAs($professeur)->get(route('dashboard'))->assertRedirect(route('professeur.events.index'));
    }
}
