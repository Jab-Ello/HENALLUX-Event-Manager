<?php

namespace App\Services\Automation;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;

/**
 * Rendu des variables contextuelles {{professor.first_name}}, {{event.date}},
 * etc. dans le sujet/corps d'un App\Models\EmailTemplate -- a partir du meme
 * contexte structure que le moteur de conditions et le resolveur d'audience
 * (voir App\Services\Automation\AutomationEngine::buildContext()), pour un
 * professeur destinataire donne.
 *
 * Une variable dont l'objet est absent du contexte (ex: {{event.name}} pour
 * un mail sans evenement) est simplement retiree, comme dans l'ancien
 * systeme (voir App\Models\MailTemplate::render()).
 */
class VariableRenderer
{
    /**
     * $escapeValues echappe chaque valeur individuellement (htmlspecialchars)
     * avant de l'inserer dans le texte -- necessaire pour un corps
     * App\Enums\EmailBodyFormat::Html (affiche tel quel, sans passer par
     * e() globalement : une valeur non echappee -- ex: prenom d'un
     * professeur auto-inscrit -- pourrait casser la mise en forme ou
     * injecter du HTML). Toujours false pour le sujet (texte brut, jamais
     * affiche comme du HTML) et pour un corps App\Enums\EmailBodyFormat::Text
     * (tout le texte est echappe d'un bloc au rendu, voir
     * resources/views/emails/custom_template.blade.php).
     */
    public function render(string $text, array $context, ?User $recipient = null, bool $escapeValues = false): string
    {
        $values = $this->values($context, $recipient);

        return preg_replace_callback('/\{\{\s*([a-zA-Z0-9_.]+)\s*\}\}/', function (array $matches) use ($values, $escapeValues) {
            if (! array_key_exists($matches[1], $values)) {
                return '';
            }

            $value = (string) $values[$matches[1]];

            return $escapeValues ? e($value) : $value;
        }, $text);
    }

    /**
     * @return array<string, string>
     */
    public function values(array $context, ?User $recipient = null): array
    {
        /** @var ?Event $event */
        $event = $context['event'] ?? null;
        /** @var ?Registration $registration */
        $registration = $context['registration'] ?? null;
        $professor = $recipient ?? ($context['professor'] ?? null);

        return [
            'professor.first_name' => $professor?->first_name ?? '',
            'professor.last_name' => $professor?->last_name ?? '',
            'professor.full_name' => $professor?->full_name ?? '',
            'event.name' => $event?->name ?? '',
            'event.date' => $event?->event_date?->translatedFormat('d M Y') ?? '',
            'event.start_time' => $event?->event_date?->format('H:i') ?? '',
            'event.location' => $event?->address ?? '',
            'registration.status' => $registration?->status?->label() ?? '',
            // Toujours disponible, quel que soit le contexte (voir
            // App\Models\EmailTemplate::defaultVariableGroups()).
            'site_name' => (string) config('app.name'),
            // Fourni uniquement par App\Services\Automation\EmailTemplateService::sendPasswordReset()
            // pour le template systeme de reinitialisation de mot de passe
            // (voir EmailTemplate::SYSTEM_KEY_PASSWORD_RESET) -- vide sinon.
            'reset_url' => (string) ($context['reset_url'] ?? ''),
        ];
    }

    /**
     * Donnees d'exemple pour l'apercu du template (voir UI/UX -- Email
     * preview), sans dependre de vraies donnees en base.
     *
     * @return array<string, string>
     */
    public function sampleValues(): array
    {
        return [
            'professor.first_name' => 'Jean',
            'professor.last_name' => 'Dupont',
            'professor.full_name' => 'Jean Dupont',
            'event.name' => 'Portes ouvertes',
            'event.date' => '12 nov. 2026',
            'event.start_time' => '09:00',
            'event.location' => 'Site de Namur',
            'registration.status' => 'Active',
            'site_name' => (string) config('app.name'),
            'reset_url' => url('/mot-de-passe/reinitialiser/exemple-de-jeton?email=jean.dupont%40henallux.be'),
        ];
    }

    public function renderWithSampleData(string $text): string
    {
        $values = $this->sampleValues();

        return preg_replace_callback('/\{\{\s*([a-zA-Z0-9_.]+)\s*\}\}/', function (array $matches) use ($values) {
            return array_key_exists($matches[1], $values) ? $values[$matches[1]] : $matches[0];
        }, $text);
    }
}
