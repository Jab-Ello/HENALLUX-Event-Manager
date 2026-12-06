<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Selection explicite de professeurs pour un gabarit dont
     * target_type = specific_profs (voir App\Models\MailTemplate::recipients()).
     * Utilise uniquement pour les gabarits automatiques : pour un envoi
     * manuel, la selection est transmise directement au moment de l'envoi
     * (voir MailTemplateController::send) sans etre persistee ici.
     */
    public function up(): void
    {
        Schema::create('mail_template_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mail_template_id')->constrained('mail_templates')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['mail_template_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_template_recipients');
    }
};
