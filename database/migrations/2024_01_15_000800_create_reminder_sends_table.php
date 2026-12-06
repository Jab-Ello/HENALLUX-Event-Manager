<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Trace, pour chaque couple (gabarit de rappel, evenement), si l'envoi a
     * deja eu lieu -- un gabarit etant desormais global (voir
     * reminder_templates), c'est ce couple qui determine si un envoi est du,
     * et non plus un simple champ "sent_at" sur une regle liee a un seul
     * evenement (voir App\Services\ReminderService::dueSends()).
     */
    public function up(): void
    {
        Schema::create('reminder_sends', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reminder_template_id')->constrained('reminder_templates')->cascadeOnDelete();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->dateTime('sent_at');
            $table->unsignedInteger('recipients_count')->default(0);
            $table->timestamps();

            $table->unique(['reminder_template_id', 'event_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminder_sends');
    }
};
