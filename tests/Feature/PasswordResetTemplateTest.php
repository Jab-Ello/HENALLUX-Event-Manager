<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Mail\CustomTemplateMail;
use App\Models\Domain;
use App\Models\EmailTemplate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * Couvre le remplacement de l'ancien mail fige App\Mail\ResetPasswordMail par
 * le template systeme editable EmailTemplate::SYSTEM_KEY_PASSWORD_RESET (voir
 * migration 2024_01_15_003400 et App\Services\Automation\EmailTemplateService::sendPasswordReset()) :
 * utilise par le "mot de passe oublie" de la route admin "secrete" (seul
 * compte pouvant encore se connecter par mot de passe, voir routes/web.php).
 * La creation d'un compte professeur depuis l'admin
 * (App\Services\ProfesseurService::create()) n'envoie plus cet e-mail depuis
 * que la connexion se fait exclusivement via SSO Keycloak (voir
 * test_admin_creating_a_professeur_no_longer_sends_an_invitation_email).
 */
class PasswordResetTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_uses_the_editable_system_template(): void
    {
        Mail::fake();

        $professeur = User::factory()->create(['email' => 'jean.dupont@henallux.be']);

        Password::sendResetLink(['email' => $professeur->email]);

        Mail::assertSent(CustomTemplateMail::class, function (CustomTemplateMail $mail) use ($professeur) {
            return $mail->hasTo($professeur->email)
                && str_contains($mail->renderedSubject, (string) config('app.name'))
                && str_contains($mail->renderedBody, $professeur->first_name)
                && str_contains($mail->renderedBody, 'reinitialiser');
        });
    }

    /**
     * Regression : une parenthese manquante dans la vue faisait planter la
     * page "mot de passe oublie" (erreur 500), en local comme en production.
     */
    public function test_forgot_password_page_renders(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee(substr(route('password.email'), 4), false);
    }

    public function test_admin_creating_a_professeur_no_longer_sends_an_invitation_email(): void
    {
        Mail::fake();

        $admin = User::factory()->admin()->create();
        $domain = Domain::create(['name' => 'Technique']);

        $response = $this->actingAs($admin)->post(route('admin.professeurs.store'), [
            'first_name' => 'Julie',
            'last_name' => 'Martin',
            'email' => 'julie.martin@henallux.be',
            'role' => UserRole::Professeur->value,
            'domain_id' => $domain->id,
            'workload_input_type' => 'tenths',
            'workload_tenths' => 5,
        ]);

        $response->assertRedirect(route('admin.professeurs.index'));

        // Plus de mot de passe a definir : la personne se connectera avec
        // son compte de l'ecole (SSO) (voir Auth\KeycloakSsoController).
        Mail::assertNotSent(CustomTemplateMail::class);
    }

    public function test_editing_the_system_template_changes_the_rendered_email_content(): void
    {
        Mail::fake();

        $template = EmailTemplate::query()->where('system_key', EmailTemplate::SYSTEM_KEY_PASSWORD_RESET)->firstOrFail();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('admin.mails.templates.update', $template), [
            'name' => $template->name,
            'subject' => 'Bienvenue sur {{site_name}} !',
            'body' => '<p>Coucou {{professor.first_name}}, clique ici : {{reset_url}}</p>',
        ]);

        $professeur = User::factory()->create(['email' => 'marie.robert@henallux.be']);
        Password::sendResetLink(['email' => $professeur->email]);

        Mail::assertSent(CustomTemplateMail::class, function (CustomTemplateMail $mail) use ($professeur) {
            return $mail->hasTo($professeur->email)
                && $mail->renderedSubject === 'Bienvenue sur '.config('app.name').' !'
                && str_contains($mail->renderedBody, 'Coucou '.$professeur->first_name);
        });
    }

    public function test_the_system_template_cannot_be_deleted(): void
    {
        $template = EmailTemplate::query()->where('system_key', EmailTemplate::SYSTEM_KEY_PASSWORD_RESET)->firstOrFail();
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->delete(route('admin.mails.templates.destroy', $template));

        $response->assertRedirect(route('admin.mails.index'));
        $this->assertDatabaseHas('email_templates', ['id' => $template->id]);
    }
}
