<?php

namespace App\Models;

use App\Enums\AutomationAudienceType;
use App\Enums\AutomationTriggerType;
use App\Enums\ReminderDelayUnit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Regle d'automatisation : QUAND [trigger] / SI [conditions] / POUR
 * [audience] / ALORS [actions] -- voir App\Services\Automation\AutomationEngine
 * pour l'execution. Le contenu envoye (voir actions -> AutomationAction ->
 * EmailTemplate) est toujours reference, jamais duplique ici.
 */
class Automation extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'enabled',
        'trigger_key',
        'trigger_config',
        'conditions',
        'audience_type',
        'audience_config',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'trigger_key' => AutomationTriggerType::class,
            'trigger_config' => 'array',
            'conditions' => 'array',
            'audience_type' => AutomationAudienceType::class,
            'audience_config' => 'array',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function actions(): HasMany
    {
        return $this->hasMany(AutomationAction::class)->orderBy('position');
    }

    public function runs(): HasMany
    {
        return $this->hasMany(AutomationRun::class);
    }

    public function latestRun(): ?AutomationRun
    {
        return $this->runs()->latest('run_at')->first();
    }

    /**
     * Delai configure pour un declencheur "event_approaching" (voir
     * AutomationTriggerType::requiresDelayConfig()).
     */
    public function delayValue(): ?int
    {
        return $this->trigger_config['delay_value'] ?? null;
    }

    public function delayUnit(): ?string
    {
        return $this->trigger_config['delay_unit'] ?? null;
    }

    public function delayDirection(): string
    {
        return $this->trigger_config['direction'] ?? 'before';
    }

    /**
     * Instant cible par rapport a la date de l'evenement pour ce
     * declencheur -- avant ou apres, selon delayDirection().
     */
    public function computeTargetAt(Event $event): ?\DateTimeInterface
    {
        $value = $this->delayValue();
        $unit = $this->delayUnit();

        if (! $value || ! $unit) {
            return null;
        }

        $interval = $unit === 'days' ? new \DateInterval("P{$value}D") : new \DateInterval("PT{$value}H");
        $date = clone $event->event_date;

        return $this->delayDirection() === 'after' ? $date->add($interval) : $date->sub($interval);
    }

    /**
     * Delai (en secondes) configure pour un declencheur "bloc" a delai
     * facultatif (voir AutomationTriggerType::supportsOptionalDelay()) -- 0
     * si aucun delai n'est configure, ce qui correspond au comportement par
     * defaut inchange : envoi immediat, des que l'action reelle se produit.
     * Ne s'applique jamais a "event_approaching", qui a sa propre semantique
     * avant/apres la date de l'evenement (voir computeTargetAt() ci-dessus).
     */
    public function blockTriggerDelaySeconds(): int
    {
        if (! $this->trigger_key->supportsOptionalDelay()) {
            return 0;
        }

        $value = (int) ($this->trigger_config['delay_value'] ?? 0);

        if ($value <= 0) {
            return 0;
        }

        $unit = $this->trigger_config['delay_unit'] ?? ReminderDelayUnit::Hours->value;

        return $unit === ReminderDelayUnit::Days->value ? $value * 86400 : $value * 3600;
    }

    /**
     * Resume lisible "Quand : ... / Pour : ... / Alors : ..." affiche dans
     * la liste et en tete du generateur de regles (voir UI/UX -- Résumé).
     */
    public function summary(): array
    {
        $when = $this->trigger_key->label();

        if ($this->trigger_key->requiresDelayConfig() && $this->delayValue()) {
            $unitLabel = $this->delayUnit() === 'days' ? 'jour(s)' : 'heure(s)';
            $directionLabel = $this->delayDirection() === 'after' ? 'après' : 'avant';
            $when = "Évènement → {$this->delayValue()} {$unitLabel} {$directionLabel}";
        } elseif ($this->trigger_key->supportsOptionalDelay() && $this->blockTriggerDelaySeconds() > 0) {
            $unitLabel = $this->delayUnit() === 'days' ? 'jour(s)' : 'heure(s)';
            $when = "{$when} → {$this->delayValue()} {$unitLabel} après";
        }

        return [
            'when' => $when,
            'for' => $this->audience_type->label(),
            'then' => $this->actions->map(fn (AutomationAction $action) => $action->summaryLabel())->implode(', ') ?: 'Aucune action configurée',
        ];
    }
}
