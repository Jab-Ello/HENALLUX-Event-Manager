<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Couvre la limitation du nombre de tentatives sur la connexion classique
 * par mot de passe (voir routes/web.php, middleware "throttle:5,1") : sans
 * cette protection, rien n'empêchait d'essayer un grand nombre de mots de
 * passe en boucle contre un compte connu (voir aussi le compte admin par
 * défaut d'AdminUserSeeder). Depuis que la connexion publique est reservee
 * au SSO Keycloak, cette connexion classique n'existe plus que sur la route
 * admin "secrete" (voir config('henallux.admin_login_path')) et n'accepte
 * que les comptes administrateur (voir Auth\LoginController::store()).
 */
class LoginThrottleTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_is_rate_limited_after_five_attempts_per_minute(): void
    {
        $admin = User::factory()->admin()->create();

        for ($i = 0; $i < 5; $i++) {
            $response = $this->post(route('admin.login.store'), [
                'email' => $admin->email,
                'password' => 'mauvais-mot-de-passe',
            ]);

            $response->assertSessionHasErrors('email');
        }

        // La 6e tentative dans la meme minute est bloquee par le limiteur,
        // avant meme d'atteindre Auth::attempt().
        $this->post(route('admin.login.store'), [
            'email' => $admin->email,
            'password' => 'mauvais-mot-de-passe',
        ])->assertStatus(429);
    }

    public function test_a_correct_admin_login_within_the_limit_still_works(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->post(route('admin.login.store'), [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $response->assertRedirect();
        $this->assertAuthenticatedAs($admin);
    }

    public function test_a_non_admin_account_is_rejected_even_with_the_correct_password(): void
    {
        $professeur = User::factory()->create();

        $response = $this->post(route('admin.login.store'), [
            'email' => $professeur->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
