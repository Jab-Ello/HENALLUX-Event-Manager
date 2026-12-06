<?php

namespace App\Jobs;

use App\Models\Automation;
use App\Services\Automation\AutomationEngine;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Exécute une automatisation à déclencheur "bloc" (inscription créée/annulée,
 * charge complétée, évènement créé) après le délai facultatif configuré sur
 * cette automatisation (voir Automation::blockTriggerDelaySeconds()) --
 * dispatché avec ->delay() par App\Services\Automation\AutomationEngine::dispatch()
 * dès que ce délai est supérieur à zéro. Sans délai (cas "Immédiat", par
 * défaut et comportement historique inchangé), le même déclencheur exécute
 * l'automatisation directement et de manière synchrone, sans passer par ce
 * job.
 *
 * Le contexte (event/registration/professor) est re-sérialisé via les
 * modèles (SerializesModels parcourt aussi les propriétés de type tableau) :
 * au moment de l'exécution différée, ce sont les données À JOUR qui sont
 * évaluées (ex: une inscription entre-temps annulée), jamais un instantané
 * figé au moment du déclenchement initial.
 *
 * Même infrastructure de queue que App\Jobs\SendAutomationEmailJob : la queue
 * "database" est vidée par le planificateur existant (queue:work
 * --stop-when-empty, voir routes/console.php), y compris pour les jobs
 * différés puisque Laravel ne les rend disponibles qu'à partir de leur
 * available_at.
 */
class RunDelayedAutomationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [60, 300, 900];

    public function __construct(
        public readonly Automation $automation,
        public readonly array $context,
    ) {
    }

    public function handle(AutomationEngine $engine): void
    {
        $engine->run($this->automation, $this->context);
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("Automatisation #{$this->automation->id} ({$this->automation->name}) : échec de l'exécution différée après {$this->tries} tentative(s) : {$exception->getMessage()}");
    }
}
