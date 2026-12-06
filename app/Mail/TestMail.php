<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Envoyé depuis la page "Configuration du site" (Admin\SiteSettingsController,
 * carte SMTP -- anciennement une page dédiée Admin\MailSettingsController,
 * déplacée ici) pour vérifier qu'un réglage fonctionne réellement avant de l'utiliser pour
 * les templates de mail et les invitations. Envoi synchrone (pas de ShouldQueue).
 */
class TestMail extends Mailable
{
    use Queueable, SerializesModels;

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Test de configuration - '.config('app.name'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.test');
    }
}
