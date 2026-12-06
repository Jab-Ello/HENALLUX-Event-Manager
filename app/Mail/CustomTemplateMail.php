<?php

namespace App\Mail;

use App\Models\Event;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Envoi d'un contenu de mail deja rendu (placeholders remplaces) -- par
 * App\Services\Automation\VariableRenderer pour une automatisation (voir
 * App\Services\Automation\ActionExecutor et App\Jobs\SendAutomationEmailJob),
 * ou directement pour un apercu de test (voir
 * App\Services\Automation\EmailTemplateService::sendPreview()). Ce mailable
 * lui-meme ne connait rien du moteur d'automatisation : il se contente
 * d'afficher un sujet/corps deja prets.
 *
 * $isHtml correspond au App\Enums\EmailBodyFormat du template d'origine :
 * true pour un corps produit par l'editeur de texte enrichi (affiche tel
 * quel), false pour un corps en texte brut d'avant cet editeur (affiche via
 * nl2br(e()), comme avant -- voir resources/views/emails/custom_template.blade.php).
 */
class CustomTemplateMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $renderedSubject,
        public readonly string $renderedBody,
        public readonly ?Event $event = null,
        public readonly bool $isHtml = true,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->renderedSubject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.custom_template',
            with: [
                'renderedBody' => $this->renderedBody,
                'event' => $this->event,
                'isHtml' => $this->isHtml,
            ],
        );
    }
}
