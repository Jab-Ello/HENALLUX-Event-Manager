<?php

namespace Tests\Feature;

use App\Http\Controllers\Auth\KeycloakSamlController;
use App\Models\Domain;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Couvre la connexion SSO Keycloak en SAML2 (paquet rootinc/laravel-saml2-
 * middleware, voir Auth\KeycloakSamlController et Auth\KeycloakSsoController) :
 * restriction au domaine de l'ecole, connexion directe (sans doublon) pour un
 * e-mail deja connu, et complement de "profil metier" (domaine/section/
 * charge) pour un nouveau compte -- voir
 * App\Services\ProfesseurService::registerViaSso().
 *
 * La verification cryptographique de la reponse SAML est faite par la
 * bibliotheque onelogin/php-saml : simuler une assertion signee de bout en
 * bout testerait cette bibliotheque, pas notre code. On teste donc la
 * frontiere que NOTRE code consomme (KeycloakSamlController::signIn(), qui
 * recoit les attributs d'une assertion deja validee) ainsi que la facon dont
 * les routes se comportent face a des requetes invalides. Limite : la
 * verification CSRF est desactivee par Laravel pendant les tests, l'exemption
 * de /login/saml2callback (bootstrap/app.php) n'est donc pas couverte ici.
 */
class KeycloakSsoTest extends TestCase
{
    use RefreshDatabase;

    private function configureIdp(): void
    {
        config([
            'saml2.idp.entity_id' => 'https://sso.exemple.be/realms/henallux',
            'saml2.idp.sso' => 'https://sso.exemple.be/realms/henallux/protocol/saml',
            'saml2.idp.slo' => 'https://sso.exemple.be/realms/henallux/protocol/saml',
            'saml2.idp.x509' => 'MIIB-certificat-factice-pour-les-tests',
        ]);
    }

    private function signIn(array $attributes, string $nameId = 'identifiant-opaque'): \Illuminate\Http\RedirectResponse
    {
        $request = Request::create('/login/saml2callback', 'POST');
        $request->setLaravelSession($this->app['session.store']);

        return $this->app->make(KeycloakSamlController::class)->signIn($request, $attributes, $nameId);
    }

    private function samlAttributes(string $email, string $firstName = 'Jean', string $lastName = 'Dupont'): array
    {
        return [
            'email' => [$email],
            'firstName' => [$firstName],
            'lastName' => [$lastName],
        ];
    }

    public function test_redirect_shows_a_friendly_error_when_the_idp_is_not_configured(): void
    {
        config(['saml2.idp.entity_id' => null, 'saml2.idp.sso' => null, 'saml2.idp.x509' => null, 'saml2.idp.cert_fingerprint' => null]);

        $response = $this->get(route('sso.keycloak.redirect'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_redirect_requires_the_idp_certificate(): void
    {
        $this->configureIdp();
        config(['saml2.idp.x509' => null, 'saml2.idp.cert_fingerprint' => null]);

        $this->get(route('sso.keycloak.redirect'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
    }

    public function test_redirect_sends_the_user_to_keycloak_with_a_saml_request(): void
    {
        $this->configureIdp();

        $response = $this->get(route('sso.keycloak.redirect'));

        $response->assertRedirect();
        $location = $response->headers->get('Location');
        $this->assertStringStartsWith('https://sso.exemple.be/realms/henallux/protocol/saml?', $location);
        $this->assertStringContainsString('SAMLRequest=', $location);
    }

    public function test_the_package_login_url_uses_the_same_guarded_entry_point(): void
    {
        $this->configureIdp();

        $this->get(route('saml2.login'))->assertRedirect();
        $this->assertStringContainsString('SAMLRequest=', $this->get(route('saml2.login'))->headers->get('Location'));
    }

    public function test_sign_in_is_rejected_for_an_email_outside_the_school_domain(): void
    {
        $response = $this->signIn($this->samlAttributes('jean.dupont@gmail.com'));

        $this->assertSame(route('login'), $response->getTargetUrl());
        $this->assertNotNull(session('error'));
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
        $this->assertNull(session(KeycloakSamlController::SESSION_KEY));
    }

    public function test_sign_in_is_rejected_when_no_email_is_provided(): void
    {
        $response = $this->signIn(['autreAttribut' => ['x']]);

        $this->assertSame(route('login'), $response->getTargetUrl());
        $this->assertNotNull(session('error'));
        $this->assertGuest();
    }

    public function test_sign_in_falls_back_to_the_name_id_when_it_is_an_email(): void
    {
        $professeur = User::factory()->create(['email' => 'jean.dupont@henallux.be']);

        $this->signIn([], 'Jean.Dupont@henallux.be');

        $this->assertAuthenticatedAs($professeur);
    }

    public function test_sign_in_logs_in_directly_for_an_existing_account_without_creating_a_duplicate(): void
    {
        $professeur = User::factory()->create(['email' => 'jean.dupont@henallux.be']);

        $response = $this->signIn($this->samlAttributes('jean.dupont@henallux.be'));

        $this->assertSame(route('dashboard'), $response->getTargetUrl());
        $this->assertAuthenticatedAs($professeur);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_sign_in_stages_a_new_account_pending_profile_completion(): void
    {
        $response = $this->signIn($this->samlAttributes('marie.robert@henallux.be', 'Marie', 'Robert'));

        $this->assertSame(route('sso.complete-profile'), $response->getTargetUrl());
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'marie.robert@henallux.be']);
        $this->assertSame([
            'email' => 'marie.robert@henallux.be',
            'first_name' => 'Marie',
            'last_name' => 'Robert',
        ], session(KeycloakSamlController::SESSION_KEY));
    }

    public function test_the_attribute_mapping_accepts_standard_urn_names(): void
    {
        $this->signIn([
            'urn:oid:0.9.2342.19200300.100.1.3' => ['marie.robert@henallux.be'],
            'urn:oid:2.5.4.42' => ['Marie'],
            'urn:oid:2.5.4.4' => ['Robert'],
        ]);

        $this->assertSame('Marie', session(KeycloakSamlController::SESSION_KEY)['first_name']);
        $this->assertSame('Robert', session(KeycloakSamlController::SESSION_KEY)['last_name']);
    }

    public function test_an_invalid_saml_callback_is_handled_without_a_server_error(): void
    {
        $this->configureIdp();

        $response = $this->post(route('saml2.callback'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_an_invalid_logout_callback_does_not_log_the_user_out(): void
    {
        $this->configureIdp();
        $professeur = User::factory()->create();

        $response = $this->actingAs($professeur)->get(route('saml2.logout.callback'));

        $response->assertRedirect(route('login'));
        $this->assertAuthenticatedAs($professeur);
    }

    /**
     * Regression : "Deconnexion" ne fermait que la session de l'application.
     * La session Keycloak restait ouverte, et "Se connecter avec le compte de
     * l'ecole" reconnectait aussitot sans mot de passe (ex: PC partage).
     */
    public function test_logout_after_an_sso_login_also_closes_the_keycloak_session(): void
    {
        $this->configureIdp();
        $professeur = User::factory()->create();

        $response = $this->actingAs($professeur)
            ->withSession(['_rootinc_saml2_id' => 'identifiant-opaque'])
            ->post(route('logout'));

        $response->assertRedirect();
        $location = $response->headers->get('Location');
        $this->assertStringStartsWith('https://sso.exemple.be/realms/henallux/protocol/saml?', $location);
        $this->assertStringContainsString('SAMLRequest=', $location);
        $this->assertGuest();
    }

    public function test_logout_without_an_sso_session_stays_local(): void
    {
        $this->configureIdp();
        $professeur = User::factory()->create();

        $this->actingAs($professeur)->post(route('logout'))->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_logout_stays_local_when_the_idp_logout_url_is_not_configured(): void
    {
        $this->configureIdp();
        config(['saml2.idp.slo' => null]);
        $professeur = User::factory()->create();

        $this->actingAs($professeur)
            ->withSession(['_rootinc_saml2_id' => 'identifiant-opaque'])
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    /**
     * Retour de Keycloak apres la deconnexion : la session locale est deja
     * fermee (voir LoginController::destroy()), meme une reponse illisible ne
     * doit donc pas afficher "La connexion SSO a echoue".
     */
    public function test_the_keycloak_logout_return_lands_on_the_login_page_without_an_error(): void
    {
        $this->configureIdp();

        $this->get(route('saml2.logout.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionMissing('error');

        $this->assertGuest();
    }

    /**
     * Laravel desactive la verification CSRF pendant les tests : on interroge
     * donc directement le middleware pour verifier que la reponse de Keycloak
     * (POST venant d'un autre site, donc sans jeton CSRF) n'est pas bloquee,
     * et que le reste de l'application reste protege.
     */
    public function test_the_saml_callbacks_are_exempt_from_csrf_but_nothing_else(): void
    {
        $middleware = $this->app->make(VerifyCsrfToken::class);
        $inExceptArray = new \ReflectionMethod($middleware, 'inExceptArray');
        $inExceptArray->setAccessible(true);

        foreach (['/login/saml2callback', '/logout/saml2callback'] as $path) {
            $this->assertTrue($inExceptArray->invoke($middleware, Request::create($path, 'POST')), $path);
        }

        foreach (['/inscription/finaliser', '/connexion', '/login/saml2'] as $path) {
            $this->assertFalse($inExceptArray->invoke($middleware, Request::create($path, 'POST')), $path);
        }
    }

    public function test_the_sp_metadata_is_published(): void
    {
        $this->configureIdp();

        $response = $this->get(route('saml2.metadata'));

        $response->assertOk();
        $this->assertStringContainsString('EntityDescriptor', $response->getContent());
        $this->assertStringContainsString('/login/saml2callback', $response->getContent());
    }

    public function test_the_complete_profile_page_refuses_access_without_a_pending_sso_identity(): void
    {
        $response = $this->get(route('sso.complete-profile'));

        $response->assertRedirect(route('login'));
    }

    public function test_completing_the_profile_creates_the_account_with_the_saml_identity_and_logs_in(): void
    {
        $domain = Domain::create(['name' => 'Technique']);

        $response = $this->withSession([
            KeycloakSamlController::SESSION_KEY => ['email' => 'marie.robert@henallux.be', 'first_name' => 'Marie', 'last_name' => 'Robert'],
        ])->post(route('sso.complete-profile.store'), [
            'domain_id' => $domain->id,
            'workload_tenths' => 7.5,
        ]);

        $response->assertRedirect(route('dashboard'));

        $user = User::query()->where('email', 'marie.robert@henallux.be')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('Marie', $user->first_name);
        $this->assertSame('Robert', $user->last_name);
        $this->assertSame($domain->id, $user->domain_id);
        $this->assertEquals(7.5, $user->workload_tenths);
    }
}
