<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ALORS ? -- une action executee par une automatisation (voir
 * App\Models\Automation). Generique par construction : "type" selectionne
 * l'executeur (voir App\Services\Automation\ActionExecutor), "config" porte
 * ses parametres propres. Seul "send_email" existe aujourd'hui
 * (config = {"email_template_id": X}).
 */
class AutomationAction extends Model
{
    public const TYPE_SEND_EMAIL = 'send_email';

    protected $fillable = [
        'automation_id',
        'type',
        'config',
        'position',
    ];

    protected function casts(): array
    {
        return [
            'config' => 'array',
        ];
    }

    public function automation(): BelongsTo
    {
        return $this->belongsTo(Automation::class);
    }

    /**
     * config['email_template_id'] est stocke en JSON (pas de colonne dediee,
     * la table reste generique pour de futurs types d'action) : on le lit
     * via un accesseur plutot qu'une relation Eloquent classique.
     */
    public function getEmailTemplateIdAttribute(): ?int
    {
        return $this->config['email_template_id'] ?? null;
    }

    public function loadedEmailTemplate(): ?EmailTemplate
    {
        $id = $this->email_template_id;

        return $id ? EmailTemplate::find($id) : null;
    }

    public function summaryLabel(): string
    {
        return match ($this->type) {
            self::TYPE_SEND_EMAIL => 'Envoyer "'.($this->loadedEmailTemplate()?->name ?? 'template supprimé').'"',
            default => $this->type,
        };
    }
}
