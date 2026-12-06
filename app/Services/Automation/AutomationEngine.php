<?php

namespace App\Services\Automation;

use App\Enums\AutomationTriggerType;
use App\Jobs\RunDelayedAutomationJob;
use App\Models\Automation;
use App\Models\AutomationRun;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Coeur du moteur d'automatisation : evenement metier -> automatisations
 * concernees -> conditions -> audience -> actions -> job email en file.
 *
 * C'est la SEULE classe qui orchestre les quatre dimensions (TRIGGER /
 * CONDITIONS / AUDIENCE / ACTION) ; RegistrationService, EventService et le
 * planificateur ne connaissent plus que "dispatch()"/"run()", jamais les
 * details d'envoi -- voir App\Listeners\Automation\HandleAutomationEvents
 * pour le point d'entree depuis les events Laravel.
 *
 * Idempotence (voir automation_runs) : au plus UNE ligne par couple
 * (automation, sujet) -- une execution "sautee" (conditions non remplies,
 * aucun destinataire) n'est jamais persistee, pour permettre au
 * planificateur de reessayer au prochain passage (ex: un rappel "3h avant"
 * pas encore du) ; seule une execution reellement envoyee (ou ayant echoue
 * en tentant de l'etre) est enregistree, via upsert pour ne jamais violer la
 * contrainte unique en cas de nouvelle tentative apres un echec.
 */
class AutomationEngine
{
    public function __construct(
        private readonly ConditionEvaluator $conditions,
        private readonly AudienceResolver $audience,
        private readonly ActionExecutor $actions,
    ) {
    }

    /**
     * Declenche toutes les automatisations actives pour un trigger "bloc"
     * (immediat -- voir AutomationTriggerType::firesImmediately()). Une
     * automatisation avec un delai facultatif configure (voir
     * Automation::blockTriggerDelaySeconds()) n'est pas executee tout de
     * suite : elle est mise en file avec ->delay() et re-evaluee (conditions
     * comprises) au moment ou le delai expire, sur les donnees alors a jour.
     * Sans delai (0, le defaut), le comportement est inchange : execution
     * synchrone immediate.
     */
    public function dispatch(AutomationTriggerType $trigger, array $context): void
    {
        Automation::query()
            ->where('enabled', true)
            ->where('trigger_key', $trigger->value)
            ->with('actions')
            ->get()
            ->each(function (Automation $automation) use ($context) {
                $delaySeconds = $automation->blockTriggerDelaySeconds();

                if ($delaySeconds > 0) {
                    RunDelayedAutomationJob::dispatch($automation, $context)->delay(now()->addSeconds($delaySeconds));

                    return;
                }

                $this->run($automation, $context);
            });
    }

    /**
     * Execute une automatisation pour un contexte donne. $subject identifie
     * "ce sur quoi" l'automatisation s'applique (pour l'anti-doublon, voir
     * alreadyRan()) -- deduit automatiquement du contexte si non fourni.
     *
     * @return array{status: string, recipients_count: int, error: ?string}
     */
    public function run(Automation $automation, array $context, ?Model $subject = null, ?User $triggeredBy = null): array
    {
        $subject ??= $this->inferSubject($automation, $context);

        if ($subject && $this->alreadyRan($automation, $subject)) {
            return ['status' => AutomationRun::STATUS_SKIPPED, 'recipients_count' => 0, 'error' => 'Déjà exécutée pour ce sujet.'];
        }

        if (! $this->conditions->evaluate($automation->conditions, $context)) {
            return ['status' => AutomationRun::STATUS_SKIPPED, 'recipients_count' => 0, 'error' => 'Conditions non remplies.'];
        }

        $recipients = $this->audience->resolve($automation->audience_type, $automation->audience_config ?? [], $context);

        if ($recipients->isEmpty()) {
            return ['status' => AutomationRun::STATUS_SKIPPED, 'recipients_count' => 0, 'error' => 'Aucun destinataire.'];
        }

        try {
            $sentCount = 0;

            foreach ($automation->actions as $action) {
                $sentCount += $this->actions->execute($action, $recipients, $context);
            }
        } catch (\Throwable $e) {
            $this->persistRun($automation, $subject, AutomationRun::STATUS_FAILED, 0, $e->getMessage(), $triggeredBy);

            return ['status' => AutomationRun::STATUS_FAILED, 'recipients_count' => 0, 'error' => $e->getMessage()];
        }

        $this->persistRun($automation, $subject, AutomationRun::STATUS_SENT, $sentCount, null, $triggeredBy);

        return ['status' => AutomationRun::STATUS_SENT, 'recipients_count' => $sentCount, 'error' => null];
    }

    /**
     * Contexte structure partage par le moteur de conditions, le resolveur
     * d'audience et le rendu de variables -- voir App\Support\Automation\ConditionFieldRegistry
     * et App\Services\Automation\VariableRenderer.
     *
     * @return array{event: ?Event, registration: ?Registration, professor: ?User}
     */
    public static function buildContext(?Event $event = null, ?Registration $registration = null, ?User $professor = null): array
    {
        return [
            'event' => $event ?? $registration?->event,
            'registration' => $registration,
            'professor' => $professor ?? $registration?->user,
        ];
    }

    private function inferSubject(Automation $automation, array $context): ?Model
    {
        return match ($automation->trigger_key) {
            AutomationTriggerType::RegistrationCreated,
            AutomationTriggerType::RegistrationCancelled,
            AutomationTriggerType::WorkloadCompleted => $context['registration'] ?? null,
            AutomationTriggerType::EventCreated,
            AutomationTriggerType::EventApproaching => $context['event'] ?? null,
            default => null,
        };
    }

    /**
     * Seule une execution reellement envoyee (ou partiellement envoyee)
     * bloque les tentatives suivantes pour ce sujet -- un echec n'empeche
     * jamais un nouveau passage du planificateur de reessayer.
     */
    public function alreadyRan(Automation $automation, Model $subject): bool
    {
        return AutomationRun::query()
            ->where('automation_id', $automation->id)
            ->where('subject_type', $subject::class)
            ->where('subject_id', $subject->getKey())
            ->whereIn('status', [AutomationRun::STATUS_SENT, AutomationRun::STATUS_PARTIAL])
            ->exists();
    }

    private function persistRun(Automation $automation, ?Model $subject, string $status, int $count, ?string $error, ?User $triggeredBy): AutomationRun
    {
        $attributes = [
            'status' => $status,
            'recipients_count' => $count,
            'error' => $error,
            'triggered_by' => $triggeredBy?->id,
            'run_at' => now(),
        ];

        if ($subject) {
            // upsert plutot que create : si une precedente tentative pour ce
            // meme sujet a echoue, on met a jour la meme ligne au lieu d'en
            // creer une seconde (violerait la contrainte unique).
            return AutomationRun::updateOrCreate([
                'automation_id' => $automation->id,
                'subject_type' => $subject::class,
                'subject_id' => $subject->getKey(),
            ], $attributes);
        }

        return AutomationRun::create($attributes + [
            'automation_id' => $automation->id,
            'subject_type' => null,
            'subject_id' => null,
        ]);
    }
}
