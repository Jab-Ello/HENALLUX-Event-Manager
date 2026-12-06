<?php

namespace App\Jobs;

use App\Mail\CustomTemplateMail;
use App\Models\Event;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Envoi asynchrone d'un mail déclenché par une automatisation (voir
 * App\Services\Automation\ActionExecutor). Déjà rendu (sujet/corps) au
 * moment de la mise en file -- réutilise App\Mail\CustomTemplateMail, déjà
 * utilisé par l'ancien système de templates.
 *
 * Passe par la queue "database" déjà configurée (voir config/queue.php) :
 * en cas d'échec (SMTP indisponible, etc.), Laravel retente automatiquement
 * (voir $tries/$backoff) puis, après épuisement des tentatives, consigne le
 * job dans failed_jobs (déjà en place) -- voir failed().
 *
 * L'hébergement de production (Render, plan gratuit) n'a pas de worker de
 * queue permanent : la queue est vidée par le planificateur existant, déjà
 * appelé régulièrement (voir routes/console.php).
 */
class SendAutomationEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [60, 300, 900];

    public function __construct(
        public readonly string $recipientEmail,
        public readonly string $renderedSubject,
        public readonly string $renderedBody,
        public readonly ?int $eventId = null,
        public readonly bool $isHtml = true,
    ) {
    }

    public function handle(): void
    {
        $event = $this->eventId ? Event::find($this->eventId) : null;

        Mail::to($this->recipientEmail)->send(new CustomTemplateMail(
            $this->renderedSubject,
            $this->renderedBody,
            $event,
            $this->isHtml,
        ));
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("Automatisation : échec définitif de l'envoi à {$this->recipientEmail} après {$this->tries} tentative(s) : {$exception->getMessage()}");
    }
}
