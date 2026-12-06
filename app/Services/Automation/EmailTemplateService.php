<?php

namespace App\Services\Automation;

use App\Enums\EmailBodyFormat;
use App\Mail\CustomTemplateMail;
use App\Models\EmailTemplate;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

/**
 * CRUD des templates de contenu réutilisables (voir App\Models\EmailTemplate)
 * et envoi d'un aperçu de test. Ne connaît rien du déclenchement/public : ça
 * relève de App\Models\Automation (voir App\Services\Automation\AutomationService).
 */
class EmailTemplateService
{
    public function __construct(private readonly VariableRenderer $renderer)
    {
    }

    public function create(array $data, User $creator): EmailTemplate
    {
        return EmailTemplate::create([
            'name' => $data['name'],
            'subject' => $data['subject'],
            'body' => $this->sanitizeHtmlBody($data['body']),
            // Toujours produit par l'éditeur de texte enrichi (voir
            // resources/views/admin/mails/templates/_form.blade.php) : seuls
            // les templates jamais rouverts depuis cet éditeur restent en
            // "text" (voir la migration qui a introduit cette colonne).
            'body_format' => EmailBodyFormat::Html->value,
            'created_by' => $creator->id,
        ]);
    }

    public function update(EmailTemplate $template, array $data): EmailTemplate
    {
        $template->update([
            'name' => $data['name'],
            'subject' => $data['subject'],
            'body' => $this->sanitizeHtmlBody($data['body']),
            'body_format' => EmailBodyFormat::Html->value,
        ]);

        return $template->fresh();
    }

    /**
     * Retire les constructions HTML dangereuses d'un corps de template avant
     * son enregistrement : <script>, gestionnaires d'évènements ("onclick",
     * "onerror"...) et URI "javascript:" dans un href/src.
     *
     * Le corps est ensuite réaffiché tel quel (non échappé) à deux endroits :
     * dans l'éditeur riche de tout admin qui rouvre ce template (voir
     * templates/_form.blade.php, {!! $editorInitialHtml !!}) et, pour les
     * variables non échappées d'un mail HTML, dans le mail effectivement
     * envoyé (voir VariableRenderer::render(), qui échappe déjà chaque
     * VALEUR de variable injectée mais pas le HTML statique du template lui-
     * même). Sans ce filtre, un admin pourrait stocker un <script> qui
     * s'exécuterait dans le navigateur d'un AUTRE admin ouvrant ce même
     * template pour le modifier -- l'éditeur riche du navigateur ne génère
     * jamais ce genre de balise lui-même, mais rien n'empêche techniquement
     * un appel direct au endpoint (devtools, requête manuelle) de le tenter.
     *
     * Volontairement une liste noire ciblée plutôt qu'un analyseur HTML
     * complet (pas de dépendance Composer disponible dans cet environnement
     * pour un vrai "HTML purifier") : suffisant contre le vecteur réellement
     * exploitable ici (un admin malveillant), pas conçu pour neutraliser du
     * HTML arbitrairement complexe.
     */
    private function sanitizeHtmlBody(string $html): string
    {
        // <script>...</script>, y compris sur plusieurs lignes.
        $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html) ?? $html;

        // Attributs "on..." (onclick, onerror, onload...), quel que soit le
        // type de guillemets utilise.
        $html = preg_replace('/\s+on[a-z]+\s*=\s*"[^"]*"/i', '', $html) ?? $html;
        $html = preg_replace("/\s+on[a-z]+\s*=\s*'[^']*'/i", '', $html) ?? $html;

        // href/src="javascript:..." (executerait du code au clic/chargement).
        $html = preg_replace('/(href|src)(\s*=\s*)"javascript:[^"]*"/i', '$1$2"#"', $html) ?? $html;
        $html = preg_replace("/(href|src)(\s*=\s*)'javascript:[^']*'/i", '$1$2\'#\'', $html) ?? $html;

        return $html;
    }

    public function delete(EmailTemplate $template): void
    {
        $template->delete();
    }

    /**
     * Envoie un aperçu du rendu, données d'exemple à l'appui (voir UI/UX --
     * Email preview), à une adresse donnée.
     */
    public function sendPreview(EmailTemplate $template, string $email): void
    {
        Mail::to($email)->send(new CustomTemplateMail(
            $this->renderer->renderWithSampleData($template->subject),
            $this->renderer->renderWithSampleData($template->body),
            null,
            $template->body_format === EmailBodyFormat::Html,
        ));
    }

    /**
     * Seul appel de ce service en dehors du CRUD/aperçu : envoie le mail de
     * "mot de passe" (choix initial à la création d'un compte par l'admin, ou
     * réinitialisation "mot de passe oublié" -- les deux passent par le même
     * mécanisme, voir App\Models\User::sendPasswordResetNotification() et
     * App\Services\ProfesseurService::create()) en rendant le template
     * système éditable EmailTemplate::SYSTEM_KEY_PASSWORD_RESET plutôt qu'un
     * contenu figé en dur (voir migration 2024_01_15_003400).
     *
     * Envoi synchrone (CustomTemplateMail n'implémente pas ShouldQueue,
     * Mail::send() plutôt que Mail::queue()) pour ne pas dépendre d'un
     * worker, comme l'ancien App\Mail\ResetPasswordMail qu'il remplace.
     */
    public function sendPasswordReset(User $professor, string $resetUrl): void
    {
        $template = EmailTemplate::query()->where('system_key', EmailTemplate::SYSTEM_KEY_PASSWORD_RESET)->first();

        // Filet de sécurité si la migration de seed n'a pas encore tourné :
        // un contenu minimal figé plutôt qu'une erreur ou un mail vide.
        if (! $template) {
            Mail::to($professor->email)->send(new CustomTemplateMail(
                'Votre accès à '.config('app.name'),
                "Bonjour {$professor->first_name},\n\nChoisissez votre mot de passe : {$resetUrl}",
                null,
                false,
            ));

            return;
        }

        $context = ['professor' => $professor, 'reset_url' => $resetUrl];
        $isHtml = $template->body_format === EmailBodyFormat::Html;

        Mail::to($professor->email)->send(new CustomTemplateMail(
            $this->renderer->render($template->subject, $context, $professor),
            $this->renderer->render($template->body, $context, $professor, $isHtml),
            null,
            $isHtml,
        ));
    }
}
