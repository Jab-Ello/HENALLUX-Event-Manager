<?php

namespace App\Listeners\Automation;

use App\Enums\AutomationTriggerType;
use App\Events\EventCreated;
use App\Events\RegistrationCancelled;
use App\Events\RegistrationCreated;
use App\Events\WorkloadCompleted;
use App\Services\Automation\AutomationEngine;
use Throwable;

/**
 * Seul point de contact entre les events metier (inscription, annulation,
 * charge completee, evenement cree) et le moteur d'automatisation. Chaque
 * methode construit le contexte structure attendu par le moteur puis lui
 * delegue tout le reste (conditions, audience, actions) -- voir
 * App\Services\Automation\AutomationEngine::dispatch().
 *
 * Une automatisation ne doit jamais empecher l'action qui l'a declenchee
 * (voir safely()) : une automatisation en erreur (mal configuree, base ou
 * serveur de mail indisponible...) ne doit pas transformer une inscription
 * reussie en page d'erreur, ni bloquer les suivantes.
 *
 * Enregistre explicitement dans App\Providers\AppServiceProvider::boot()
 * (pas d'auto-decouverte : les noms de methodes ne commencent pas par
 * "handle", voir le commentaire a cote de EventFacade::listen() la-bas).
 */
class HandleAutomationEvents
{
    public function __construct(private readonly AutomationEngine $engine)
    {
    }

    public function onRegistrationCreated(RegistrationCreated $event): void
    {
        $this->safely(fn () => $this->engine->dispatch(
            AutomationTriggerType::RegistrationCreated,
            AutomationEngine::buildContext(registration: $event->registration),
        ));
    }

    public function onRegistrationCancelled(RegistrationCancelled $event): void
    {
        $this->safely(fn () => $this->engine->dispatch(
            AutomationTriggerType::RegistrationCancelled,
            AutomationEngine::buildContext(registration: $event->registration),
        ));
    }

    public function onWorkloadCompleted(WorkloadCompleted $event): void
    {
        $this->safely(fn () => $this->engine->dispatch(
            AutomationTriggerType::WorkloadCompleted,
            AutomationEngine::buildContext(registration: $event->registration),
        ));
    }

    public function onEventCreated(EventCreated $event): void
    {
        $this->safely(fn () => $this->engine->dispatch(
            AutomationTriggerType::EventCreated,
            AutomationEngine::buildContext(event: $event->event),
        ));
    }

    /**
     * L'erreur est consignee dans le journal Laravel (report()) au lieu de
     * remonter jusqu'a l'utilisateur.
     */
    private function safely(callable $callback): void
    {
        try {
            $callback();
        } catch (Throwable $e) {
            report($e);
        }
    }
}
