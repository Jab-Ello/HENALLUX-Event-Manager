<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Historique + garde-fou anti-doublon des executions d'automatisation
     * (voir App\Models\AutomationRun et App\Services\Automation\AutomationEngine::run()).
     *
     * subject_type/subject_id identifient "ce sur quoi" l'automatisation a
     * ete executee (ex: Event#12 pour un rappel "avant l'evenement",
     * Registration#45 pour "a l'inscription") : la contrainte unique sur
     * (automation_id, subject_type, subject_id) garantit qu'une meme
     * automatisation ne s'execute jamais deux fois pour le meme sujet, meme
     * si le planificateur repasse dessus. NULL/NULL (envoi manuel, ou
     * automatisation sans sujet identifiable) n'est jamais deduplique --
     * comportement standard d'un index unique (NULL != NULL).
     */
    public function up(): void
    {
        Schema::create('automation_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('automation_id')->constrained('automations')->cascadeOnDelete();
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('status')->default('sent'); // sent | partial | failed | skipped
            $table->unsignedInteger('recipients_count')->default(0);
            $table->text('error')->nullable();
            $table->foreignId('triggered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('run_at');
            $table->timestamps();

            $table->unique(['automation_id', 'subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('automation_runs');
    }
};
