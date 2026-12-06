<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ALORS : action(s) executee(s) quand une automatisation se declenche
     * (voir App\Models\AutomationAction). Une automatisation peut avoir
     * plusieurs actions, executees dans l'ordre de "position". Seul le type
     * "send_email" existe pour l'instant (config = {"email_template_id": X}),
     * mais la table est deja generique : un futur "send_notification" ou
     * "create_task" n'ajoute qu'un type + un executeur (voir
     * App\Support\Automation\ActionExecutor), jamais de colonne.
     */
    public function up(): void
    {
        Schema::create('automation_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('automation_id')->constrained('automations')->cascadeOnDelete();
            $table->string('type');
            $table->json('config')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('automation_actions');
    }
};
