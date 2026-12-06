<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Regle d'automatisation generique (voir App\Models\Automation) :
     * QUAND [trigger_key/trigger_config] / SI [conditions] / POUR [audience_type/
     * audience_config] / ALORS [voir automation_actions]. Les quatre
     * dimensions sont volontairement indépendantes -- ajouter un nouveau
     * declencheur, champ de condition ou type d'audience ne necessite jamais
     * de nouvelle colonne ici, seulement d'etoffer les registres/enums
     * correspondants (voir App\Enums\AutomationTriggerType,
     * App\Support\Automation\ConditionFieldRegistry, App\Enums\AutomationAudienceType).
     */
    public function up(): void
    {
        Schema::create('automations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('enabled')->default(true);

            // QUAND : voir App\Enums\AutomationTriggerType. trigger_config
            // porte les parametres propres au declencheur (ex: delai +
            // unite + sens pour "event_approaching").
            $table->string('trigger_key');
            $table->json('trigger_config')->nullable();

            // SI : arbre de conditions au format
            // {"groups": [{"rules":[{"field":..,"operator":..,"value":..}, ...]}, ...]}
            // -- les regles d'un groupe sont combinees en OU, les groupes
            // entre eux en ET (permet d'exprimer (A OU B) ET C). Nul ou
            // absent = aucune condition (l'automatisation s'applique toujours).
            $table->json('conditions')->nullable();

            // POUR : voir App\Enums\AutomationAudienceType. Toujours separe
            // du declencheur.
            $table->string('audience_type');
            $table->json('audience_config')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['trigger_key', 'enabled']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('automations');
    }
};
