<?php

namespace App\Console\Commands;

use App\Enums\AutomationTriggerType;
use App\Models\Automation;
use App\Models\AutomationRun;
use App\Models\Event;
use App\Services\Automation\AutomationEngine;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Remplace mails:send-scheduled-templates : vérifie, à chaque passage du
 * planificateur, les automatisations à déclencheur "event_approaching" dont
 * l'instant cible (event_date +/- délai, voir Automation::computeTargetAt())
 * est arrivé à échéance pour un évènement donné, et les exécute via
 * AutomationEngine (qui assure lui-même l'idempotence, voir
 * AutomationEngine::alreadyRan()).
 *
 * Les déclencheurs "bloc" (registration_created, registration_cancelled,
 * workload_completed, event_created) ne passent pas par ici : ils sont
 * émis immédiatement au moment de l'action (voir App\Listeners\Automation\HandleAutomationEvents).
 */
class RunTimeBasedAutomations extends Command
{
    protected $signature = 'automations:run-time-based';

    protected $description = "Exécute les automatisations dont le déclencheur est un délai avant/après un évènement, dès qu'il est arrivé à échéance";

    public function handle(AutomationEngine $engine): int
    {
        $automations = Automation::query()
            ->where('enabled', true)
            ->where('trigger_key', AutomationTriggerType::EventApproaching->value)
            ->with('actions')
            ->get();

        if ($automations->isEmpty()) {
            $this->info('Aucune automatisation temporelle active.');

            return self::SUCCESS;
        }

        // Fenêtre large mais bornée (les rappels "avant/après" n'ont de sens
        // que pour des évènements pas trop éloignés dans le temps) ; l'anti-
        // doublon réel est assuré par AutomationEngine, pas par cette fenêtre.
        $events = Event::query()
            ->whereBetween('event_date', [now()->subDays(370), now()->addDays(370)])
            ->get();

        $executed = 0;

        foreach ($automations as $automation) {
            foreach ($events as $event) {
                $targetAt = $automation->computeTargetAt($event);

                if (! $targetAt || Carbon::instance($targetAt)->gt(now())) {
                    continue;
                }

                $result = $engine->run($automation, AutomationEngine::buildContext(event: $event), $event);

                if ($result['status'] === AutomationRun::STATUS_SENT) {
                    $executed++;
                    $this->info("Automatisation #{$automation->id} ({$automation->name}) exécutée pour \"{$event->name}\" — {$result['recipients_count']} destinataire(s).");
                }
            }
        }

        if ($executed === 0) {
            $this->info('Rien à envoyer pour le moment.');
        }

        return self::SUCCESS;
    }
}
