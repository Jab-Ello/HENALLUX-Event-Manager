<?php

namespace App\Services\Automation;

use App\Enums\AutomationAudienceType;
use App\Enums\AutomationTriggerType;
use App\Models\Automation;
use App\Models\AutomationAction;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * CRUD des automatisations (voir App\Models\Automation) et opérations
 * admin (exécution manuelle, statut pour un évènement donné). L'exécution
 * proprement dite (conditions/audience/actions) reste dans AutomationEngine :
 * ce service ne fait que préparer/persister la configuration et lui
 * déléguer les envois.
 */
class AutomationService
{
    public function __construct(private readonly AutomationEngine $engine)
    {
    }

    public function create(array $data, User $creator): Automation
    {
        $automation = Automation::create($this->baseAttributes($data) + ['created_by' => $creator->id]);

        $this->syncActions($automation, $data);

        return $automation->fresh('actions');
    }

    public function update(Automation $automation, array $data): Automation
    {
        $automation->update($this->baseAttributes($data));

        $this->syncActions($automation, $data);

        return $automation->fresh('actions');
    }

    public function delete(Automation $automation): void
    {
        $automation->delete();
    }

    public function toggle(Automation $automation): Automation
    {
        $automation->update(['enabled' => ! $automation->enabled]);

        return $automation->fresh();
    }

    /**
     * Exécution manuelle ("Envoyer maintenant"), pour une automatisation
     * dont le déclencheur est "manual" (ou pour renvoyer un déclencheur
     * "bloc" à la main, ex: retester une règle). Aucun sujet métier réel ici
     * ("event"/"registration"/"professor" tous absents du contexte) : ce
     * n'est possible que pour une audience qui n'en a pas besoin (voir
     * AutomationAudienceType::requiresEventContext()/requiresProfessorContext(),
     * déjà vérifié à la création par StoreAutomationRequest).
     *
     * @return array{status: string, recipients_count: int, error: ?string}
     */
    public function runManually(Automation $automation, User $admin): array
    {
        return $this->engine->run($automation, AutomationEngine::buildContext(), null, $admin);
    }

    /**
     * État des automatisations "event_approaching" actives, pour un
     * évènement donné -- utilisé pour l'affichage en lecture seule sur la
     * fiche évènement (voir Admin\EventController::show()).
     *
     * @return Collection<int, array{automation: Automation, send_at: ?\DateTimeInterface, sent: bool}>
     */
    public function statusForEvent(Event $event): Collection
    {
        return Automation::query()
            ->where('enabled', true)
            ->where('trigger_key', AutomationTriggerType::EventApproaching->value)
            ->get()
            ->map(fn (Automation $automation) => [
                'automation' => $automation,
                'send_at' => $automation->computeTargetAt($event),
                'sent' => $this->engine->alreadyRan($automation, $event),
            ]);
    }

    private function baseAttributes(array $data): array
    {
        $triggerKey = AutomationTriggerType::from($data['trigger_key']);

        return [
            'name' => $data['name'],
            'enabled' => $data['enabled'] ?? true,
            'trigger_key' => $triggerKey->value,
            'trigger_config' => $this->buildTriggerConfig($triggerKey, $data),
            'conditions' => $data['conditions'] ?? null,
            'audience_type' => $data['audience_type'],
            'audience_config' => $this->buildAudienceConfig($data),
        ];
    }

    /**
     * "event_approaching" impose un délai (avant/après la date de
     * l'évènement). Un déclencheur "bloc" (inscription, etc.) accepte le même
     * genre de délai mais facultatif, toujours mesuré à partir du moment où
     * il se produit réellement -- voir AutomationTriggerType::supportsOptionalDelay()
     * et Automation::blockTriggerDelaySeconds(). Sans valeur (ou 0), aucun
     * trigger_config n'est stocké : comportement par défaut inchangé (envoi
     * immédiat, sans passer par App\Jobs\RunDelayedAutomationJob).
     */
    private function buildTriggerConfig(AutomationTriggerType $triggerKey, array $data): ?array
    {
        if ($triggerKey->requiresDelayConfig()) {
            return [
                'delay_value' => (int) $data['delay_value'],
                'delay_unit' => $data['delay_unit'],
                'direction' => $data['direction'] ?? 'before',
            ];
        }

        if ($triggerKey->supportsOptionalDelay() && (int) ($data['delay_value'] ?? 0) > 0) {
            return [
                'delay_value' => (int) $data['delay_value'],
                'delay_unit' => $data['delay_unit'],
            ];
        }

        return null;
    }

    /**
     * Reconstruit audience_config à partir des champs plats soumis par le
     * formulaire (voir StoreAutomationRequest) -- un seul sous-ensemble est
     * pertinent selon audience_type, exactement comme pour trigger_config.
     */
    private function buildAudienceConfig(array $data): ?array
    {
        $audience = AutomationAudienceType::from($data['audience_type']);

        return match ($audience) {
            AutomationAudienceType::ProfessorGroup => array_filter([
                'domain_ids' => array_map('intval', $data['domain_ids'] ?? []),
                'section_ids' => array_map('intval', $data['section_ids'] ?? []),
            ]),
            AutomationAudienceType::SpecificProfessors => [
                'user_ids' => array_map('intval', $data['user_ids'] ?? []),
            ],
            AutomationAudienceType::CustomAddresses => [
                'addresses' => $data['addresses'] ?? '',
            ],
            default => null,
        };
    }

    private function syncActions(Automation $automation, array $data): void
    {
        $automation->actions()->delete();

        if (! empty($data['email_template_id'])) {
            AutomationAction::create([
                'automation_id' => $automation->id,
                'type' => AutomationAction::TYPE_SEND_EMAIL,
                'config' => ['email_template_id' => (int) $data['email_template_id']],
                'position' => 0,
            ]);
        }
    }
}
