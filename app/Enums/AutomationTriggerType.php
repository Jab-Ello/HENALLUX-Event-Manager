<?php

namespace App\Enums;

/**
 * QUAND ? -- déclencheur d'une automatisation (voir App\Models\Automation).
 * Chaque cas correspond à un "moment métier" réel de la plateforme ; le
 * détail (délai, sens avant/après) est stocké dans Automation::trigger_config,
 * jamais dans un nouveau cas -- voir requiresDelay(). Ajouter un déclencheur
 * futur (ex: professor_updated) ne touche que ce fichier et le point du code
 * qui appelle AutomationEngine::dispatch() pour ce nouvel évènement.
 */
enum AutomationTriggerType: string
{
    // Déclenchés immédiatement, en réaction à une action réelle (voir
    // App\Listeners\Automation\HandleAutomationEvents).
    case RegistrationCreated = 'registration_created';
    case RegistrationCancelled = 'registration_cancelled';
    case WorkloadCompleted = 'workload_completed';
    case EventCreated = 'event_created';

    // Déclenché par le planificateur (voir App\Console\Commands\RunTimeBasedAutomations) :
    // un délai générique avant OU après event_date (voir trigger_config
    // 'delay_value'/'delay_unit'/'direction').
    case EventApproaching = 'event_approaching';

    // Pas de déclenchement automatique : exécuté à la demande depuis
    // l'interface (voir AutomationController::run()), avec l'audience
    // configurée sur l'automatisation.
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::RegistrationCreated => "Un professeur s'inscrit à un évènement",
            self::RegistrationCancelled => "L'inscription d'un professeur est annulée",
            self::WorkloadCompleted => 'Un professeur complète sa charge',
            self::EventCreated => "Un évènement est créé",
            self::EventApproaching => "Un évènement approche (ou vient de passer)",
            self::Manual => 'Manuellement, à la demande',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::RegistrationCreated => "Dès qu'une inscription (nouvelle ou réactivée) est enregistrée — immédiatement par défaut, ou après le délai facultatif ci-dessous.",
            self::RegistrationCancelled => "Dès qu'un administrateur annule une inscription — immédiatement par défaut, ou après le délai facultatif ci-dessous.",
            self::WorkloadCompleted => "Dès que ses évènements inscrits atteignent le quota requis pour sa période en cours — immédiatement par défaut, ou après le délai facultatif ci-dessous.",
            self::EventCreated => "Dès qu'un nouvel évènement est créé — immédiatement par défaut, ou après le délai facultatif ci-dessous.",
            self::EventApproaching => "Un délai avant (ou après) la date de l'évènement — le délai se règle ci-dessous.",
            self::Manual => "Aucun déclenchement automatique : vous lancez l'envoi vous-même depuis la liste.",
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::RegistrationCreated => 'user-plus',
            self::RegistrationCancelled => 'user-minus',
            self::WorkloadCompleted => 'check-circle',
            self::EventCreated => 'calendar',
            self::EventApproaching => 'clock',
            self::Manual => 'send',
        };
    }

    /**
     * Déclencheur immédiat ("bloc"), par opposition à EventApproaching qui
     * est évalué périodiquement par le planificateur.
     */
    public function firesImmediately(): bool
    {
        return ! in_array($this, [self::EventApproaching, self::Manual], true);
    }

    public function requiresDelayConfig(): bool
    {
        return $this === self::EventApproaching;
    }

    /**
     * Déclencheur "bloc" (immédiat) pouvant NÉANMOINS accepter un délai
     * facultatif après l'action réelle (ex: "15 minutes après l'inscription"
     * plutôt qu'immédiatement) -- 0/absent = envoi immédiat, comportement par
     * défaut inchangé. À la différence de requiresDelayConfig() (obligatoire,
     * avant/après event_date), ce délai est toujours mesuré à partir du
     * moment où le déclencheur s'est réellement produit -- voir
     * Automation::blockTriggerDelaySeconds() et
     * App\Services\Automation\AutomationEngine::dispatch().
     */
    public function supportsOptionalDelay(): bool
    {
        return $this->firesImmediately();
    }

    /**
     * Le "sujet" (voir AutomationRun) naturellement associé à ce
     * déclencheur, utilisé pour l'anti-doublon et la résolution d'audience.
     */
    public function subjectModel(): ?string
    {
        return match ($this) {
            self::RegistrationCreated, self::RegistrationCancelled, self::WorkloadCompleted => \App\Models\Registration::class,
            self::EventCreated, self::EventApproaching => \App\Models\Event::class,
            self::Manual => null,
        };
    }
}
