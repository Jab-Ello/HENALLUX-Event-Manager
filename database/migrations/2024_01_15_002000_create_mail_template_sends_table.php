<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Historique des envois d'un gabarit personnalise (manuel ou
     * automatique). Sert a la fois de journal affiche a l'admin et de trace
     * anti-doublon pour les envois automatiques : contrairement a
     * reminder_sends, pas de contrainte unique en base (un gabarit manuel ou
     * recurrent peut legitimement etre envoye plusieurs fois) -- le
     * anti-doublon des declencheurs fixed_datetime/before_event est verifie
     * cote application (voir MailTemplateService::dueAutomaticSends()).
     */
    public function up(): void
    {
        Schema::create('mail_template_sends', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mail_template_id')->constrained('mail_templates')->cascadeOnDelete();
            // Renseigne uniquement pour un envoi declenche par
            // trigger_type = before_event (un couple gabarit/evenement ne
            // doit etre envoye qu'une fois).
            $table->foreignId('event_id')->nullable()->constrained('events')->nullOnDelete();
            // manual | fixed_datetime | recurring | before_event.
            $table->string('trigger');
            $table->unsignedInteger('recipients_count')->default(0);
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('sent_at');
            $table->timestamps();

            $table->index(['mail_template_id', 'event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_template_sends');
    }
};
