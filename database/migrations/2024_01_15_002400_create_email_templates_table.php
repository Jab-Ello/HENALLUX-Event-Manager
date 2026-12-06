<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Contenu de mail reutilisable (voir App\Models\EmailTemplate) :
     * uniquement du contenu (nom, sujet, corps) -- plus aucune notion de
     * public ni de declencheur, qui vivent desormais sur App\Models\Automation.
     * Un meme template peut ainsi etre reference par plusieurs automatisations
     * (voir automation_actions.email_template_id).
     */
    public function up(): void
    {
        Schema::create('email_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('subject');
            $table->text('body');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_templates');
    }
};
