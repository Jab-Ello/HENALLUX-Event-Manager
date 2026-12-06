<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Le systeme de rappels (ReminderTemplate/ReminderSend) est remplace par
     * les gabarits de mail personnalises automatiques (voir MailTemplate,
     * notamment le declencheur "avant un evenement" qui reprend exactement
     * le meme mecanisme). reminder_sends est supprimee avant
     * reminder_templates (cle etrangere).
     */
    public function up(): void
    {
        Schema::dropIfExists('reminder_sends');
        Schema::dropIfExists('reminder_templates');
    }

    /**
     * Pas de recreation en down() : les gabarits de rappel eventuellement
     * existants ne sont pas repris automatiquement par les gabarits de mail
     * personnalises (fonctionnalites paralleles, pas une migration de
     * donnees) -- voir claude/sections-stands-statistiques.md pour le detail
     * de ce choix.
     */
    public function down(): void
    {
        //
    }
};
