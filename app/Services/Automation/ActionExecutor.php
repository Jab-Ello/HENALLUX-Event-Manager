<?php

namespace App\Services\Automation;

use App\Enums\EmailBodyFormat;
use App\Jobs\SendAutomationEmailJob;
use App\Models\AutomationAction;
use Illuminate\Support\Collection;

/**
 * ALORS ? -- execute une App\Models\AutomationAction pour une liste de
 * destinataires deja resolue (voir AudienceResolver) et un contexte donne.
 * Un seul type existe pour l'instant (send_email), mais l'ajout d'un futur
 * type (send_notification, create_task...) se fait en ajoutant un "case" ici
 * et un type dans AutomationAction, sans toucher au reste du moteur.
 */
class ActionExecutor
{
    public function __construct(private readonly VariableRenderer $renderer)
    {
    }

    /**
     * @param  Collection<int, array{email: string, user: ?\App\Models\User}>  $recipients
     */
    public function execute(AutomationAction $action, Collection $recipients, array $context): int
    {
        return match ($action->type) {
            AutomationAction::TYPE_SEND_EMAIL => $this->sendEmail($action, $recipients, $context),
            default => 0,
        };
    }

    private function sendEmail(AutomationAction $action, Collection $recipients, array $context): int
    {
        $template = $action->loadedEmailTemplate();

        if (! $template) {
            return 0;
        }

        $eventId = $context['event']?->id;
        $isHtml = $template->body_format === EmailBodyFormat::Html;

        foreach ($recipients as $recipient) {
            $subject = $this->renderer->render($template->subject, $context, $recipient['user'] ?? null);
            $body = $this->renderer->render($template->body, $context, $recipient['user'] ?? null, escapeValues: $isHtml);

            SendAutomationEmailJob::dispatch($recipient['email'], $subject, $body, $eventId, $isHtml);
        }

        return $recipients->count();
    }
}
