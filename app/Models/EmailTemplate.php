<?php

namespace App\Models;

use App\Enums\EmailBodyFormat;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * Contenu de mail réutilisable : nom, sujet, corps -- rien d'autre. Aucune
 * notion de public ni de déclencheur ici (voir App\Models\Automation) : un
 * même template peut être référencé par plusieurs automatisations (voir
 * AutomationAction::loadedEmailTemplate() et usingAutomations() ci-dessous).
 *
 * Le rendu (remplacement des variables {{professor.first_name}}, etc.) est
 * fait par App\Services\Automation\VariableRenderer à partir du même contexte
 * structuré que le moteur de conditions et le résolveur d'audience.
 *
 * Un template peut aussi être "système" (system_key non nul, voir
 * isSystem()/SYSTEM_KEY_PASSWORD_RESET) : envoyé directement par le code
 * (hors moteur d'automatisation), non supprimable depuis l'admin, mais dont
 * le contenu reste éditable comme n'importe quel autre template -- voir
 * Admin\EmailTemplateController::destroy() et
 * App\Services\Automation\EmailTemplateService::sendPasswordReset().
 */
class EmailTemplate extends Model
{
    use HasFactory;

    public const SYSTEM_KEY_PASSWORD_RESET = 'password_reset';

    /**
     * Variables affichées dans l'éditeur (voir _form) : liste volontairement
     * groupée par objet, alignée sur App\Services\Automation\VariableRenderer.
     * Un groupe "Site" ({{site_name}}) s'ajoute toujours (voir
     * defaultVariableGroups()) ; le template système de réinitialisation de
     * mot de passe affiche en plus un groupe "Compte" ({{reset_url}}) à la
     * place des groupes Évènement/Inscription, sans objet pour lui (voir
     * variableGroups()).
     */
    public const VARIABLE_GROUPS = [
        'Professeur' => ['{{professor.first_name}}', '{{professor.last_name}}', '{{professor.full_name}}'],
        'Évènement' => ['{{event.name}}', '{{event.date}}', '{{event.start_time}}', '{{event.location}}'],
        'Inscription' => ['{{registration.status}}'],
    ];

    protected $fillable = [
        'name',
        'subject',
        'body',
        'body_format',
        'created_by',
    ];

    protected $casts = [
        'body_format' => EmailBodyFormat::class,
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * automation_actions.config est un JSON (email_template_id dedans),
     * jamais une colonne dédiée -- la table reste générique pour de futurs
     * types d'action (voir App\Models\AutomationAction). On interroge donc
     * le JSON directement plutôt qu'une relation Eloquent classique.
     */
    public function usingAutomations(): Collection
    {
        return Automation::query()
            ->whereHas('actions', fn ($query) => $query
                ->where('type', AutomationAction::TYPE_SEND_EMAIL)
                ->where('config->email_template_id', $this->id))
            ->get();
    }

    public function isUsedByAutomations(): bool
    {
        return $this->usingAutomations()->isNotEmpty();
    }

    public function isSystem(): bool
    {
        return $this->system_key !== null;
    }

    public static function defaultVariableGroups(): array
    {
        return self::VARIABLE_GROUPS + ['Site' => ['{{site_name}}']];
    }

    /**
     * Groupes de variables à proposer dans l'éditeur pour CE template -- voir
     * la doc de VARIABLE_GROUPS ci-dessus. Un nouveau template (pas encore
     * enregistré, $template null dans _form) utilise defaultVariableGroups()
     * directement, sans passer par cette méthode d'instance.
     */
    public function variableGroups(): array
    {
        if ($this->system_key === self::SYSTEM_KEY_PASSWORD_RESET) {
            return [
                'Professeur' => self::VARIABLE_GROUPS['Professeur'],
                'Site' => ['{{site_name}}'],
                'Compte' => ['{{reset_url}}'],
            ];
        }

        return self::defaultVariableGroups();
    }
}
