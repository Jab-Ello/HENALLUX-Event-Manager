<?php

namespace Tests\Feature;

use App\Enums\EmailBodyFormat;
use App\Mail\CustomTemplateMail;
use App\Models\EmailTemplate;
use App\Models\User;
use App\Services\Automation\VariableRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Couvre l'editeur de texte enrichi du corps d'un template (voir
 * resources/views/admin/mails/templates/_form.blade.php) : le corps devient
 * du vrai HTML (gras/listes/liens/tableaux) au lieu d'un simple texte avec
 * retours a la ligne -- voir App\Enums\EmailBodyFormat et la migration
 * 2024_01_15_003000. Les templates crees avant ce round restent en "text" et
 * continuent de se comporter exactement comme avant (nl2br + tout le corps
 * echappe d'un bloc) tant qu'ils ne sont pas rouverts/enregistres depuis le
 * nouvel editeur -- voir App\Services\Automation\EmailTemplateService.
 */
class EmailTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_a_template_through_the_admin_ui_always_stores_it_as_html(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('admin.mails.templates.store'), [
            'name' => 'Confirmation',
            'subject' => 'Bonjour {{professor.first_name}}',
            'body' => '<p>Bonjour <strong>{{professor.first_name}}</strong></p><table><tr><td>{{event.name}}</td></tr></table>',
        ]);

        $response->assertRedirect(route('admin.mails.index'));

        $template = EmailTemplate::where('name', 'Confirmation')->firstOrFail();
        $this->assertSame(EmailBodyFormat::Html, $template->body_format);
        $this->assertStringContainsString('<table>', $template->body);
    }

    public function test_updating_a_legacy_text_template_through_the_admin_ui_switches_it_to_html(): void
    {
        $admin = User::factory()->admin()->create();

        // Simule un template cree avant l'editeur enrichi (voir la migration
        // 2024_01_15_003000, qui a marque tous les templates existants "text"
        // au moment ou la colonne a ete ajoutee).
        $template = EmailTemplate::create([
            'name' => 'Ancien rappel',
            'subject' => 'Rappel',
            'body' => "Bonjour,\n\nÀ bientôt.",
            'body_format' => EmailBodyFormat::Text,
        ]);

        // Le JS synchronise toujours du HTML dans le champ "body" avant
        // soumission (voir henalluxSyncBody()), meme pour un template converti
        // a l'affichage sans modification : on reproduit ce HTML ici.
        $response = $this->actingAs($admin)->put(route('admin.mails.templates.update', $template), [
            'name' => 'Ancien rappel',
            'subject' => 'Rappel',
            'body' => "Bonjour,<br>\n<br>\nÀ bientôt.",
        ]);

        $response->assertRedirect(route('admin.mails.index'));
        $this->assertSame(EmailBodyFormat::Html, $template->fresh()->body_format);
    }

    public function test_html_body_values_are_escaped_but_authored_markup_is_preserved(): void
    {
        $renderer = app(VariableRenderer::class);
        $professeur = User::factory()->make(['first_name' => '<script>alert(1)</script>']);

        $rendered = $renderer->render(
            '<p>Bonjour <strong>{{professor.first_name}}</strong></p>',
            ['professor' => $professeur],
            $professeur,
            escapeValues: true,
        );

        $this->assertStringContainsString('<strong>&lt;script&gt;alert(1)&lt;/script&gt;</strong>', $rendered);
        $this->assertStringContainsString('<p>Bonjour', $rendered);
    }

    public function test_text_body_values_are_not_individually_escaped(): void
    {
        // Comportement historique inchange : le corps entier est echappe
        // d'un bloc par la vue (voir custom_template.blade.php), pas variable
        // par variable -- escapeValues doit donc rester false ici.
        $renderer = app(VariableRenderer::class);
        $professeur = User::factory()->make(['first_name' => 'Jean']);

        $rendered = $renderer->render('Bonjour {{professor.first_name}}', ['professor' => $professeur], $professeur);

        $this->assertSame('Bonjour Jean', $rendered);
    }

    public function test_html_format_mail_is_rendered_raw(): void
    {
        $mail = new CustomTemplateMail('Sujet', '<table><tr><td>Contenu</td></tr></table>', null, true);

        $html = $mail->render();

        $this->assertStringContainsString('<table><tr><td>Contenu</td></tr></table>', $html);
    }

    public function test_legacy_text_format_mail_still_gets_nl2br_and_escaping(): void
    {
        $mail = new CustomTemplateMail('Sujet', "Ligne 1\nLigne 2 <b>brut</b>", null, false);

        $html = $mail->render();

        $this->assertStringContainsString('Ligne 1<br', $html);
        $this->assertStringContainsString('&lt;b&gt;brut&lt;/b&gt;', $html);
    }

    public function test_preview_endpoint_reports_the_body_format(): void
    {
        $admin = User::factory()->admin()->create();
        $htmlTemplate = EmailTemplate::create([
            'name' => 'Html', 'subject' => 'S', 'body' => '<p>Bonjour</p>', 'body_format' => EmailBodyFormat::Html,
        ]);
        $textTemplate = EmailTemplate::create([
            'name' => 'Texte', 'subject' => 'S', 'body' => 'Bonjour', 'body_format' => EmailBodyFormat::Text,
        ]);

        $this->actingAs($admin)->getJson(route('admin.mails.templates.preview', $htmlTemplate))
            ->assertJson(['isHtml' => true]);

        $this->actingAs($admin)->getJson(route('admin.mails.templates.preview', $textTemplate))
            ->assertJson(['isHtml' => false]);
    }

    /**
     * Voir App\Services\Automation\EmailTemplateService::sanitizeHtmlBody() :
     * un <script> (ou un gestionnaire d'evenement "on...") envoye directement
     * a l'endpoint, sans passer par l'editeur riche du navigateur, ne doit
     * jamais atteindre le corps stocke -- un autre admin rouvrant ce meme
     * template dans l'editeur executerait sinon ce code dans son navigateur.
     */
    public function test_a_script_tag_submitted_directly_is_stripped_from_the_stored_body(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.mails.templates.store'), [
            'name' => 'Piege',
            'subject' => 'Sujet',
            'body' => '<p>Bonjour</p><script>alert(document.cookie)</script><img src="x" onerror="alert(1)">',
        ]);

        $template = EmailTemplate::where('name', 'Piege')->firstOrFail();

        $this->assertStringNotContainsString('<script', $template->body);
        $this->assertStringNotContainsString('onerror', $template->body);
        $this->assertStringContainsString('<p>Bonjour</p>', $template->body);
    }
}
