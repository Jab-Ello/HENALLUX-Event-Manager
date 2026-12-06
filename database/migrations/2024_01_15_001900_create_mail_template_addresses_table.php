<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adresses e-mail libres (sans compte utilisateur necessaire) pour un
     * gabarit dont target_type = custom_addresses (voir
     * App\Models\MailTemplate::addresses()). Comme pour les destinataires
     * specifiques, uniquement utilise pour les gabarits automatiques.
     */
    public function up(): void
    {
        Schema::create('mail_template_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mail_template_id')->constrained('mail_templates')->cascadeOnDelete();
            $table->string('email');
            // Nom facultatif affiche/utilise pour la personnalisation basique
            // (sinon le mail reste generique, aucun compte utilisateur n'existe).
            $table->string('label')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_template_addresses');
    }
};
