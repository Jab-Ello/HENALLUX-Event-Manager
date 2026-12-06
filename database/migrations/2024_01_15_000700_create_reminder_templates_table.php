<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reminder_templates', function (Blueprint $table) {
            $table->id();

            $table->string('subject');
            // Corps du gabarit avec placeholders (ex: {{PRENOM}}, {{NOM}}...),
            // voir App\Models\ReminderTemplate::render().
            $table->text('body');

            // Delai avant l'evenement auquel le rappel doit partir, ex: 3 jours,
            // 12 heures (voir App\Enums\ReminderDelayUnit).
            $table->unsignedInteger('delay_value');
            $table->string('delay_unit');

            // Un gabarit inactif ne declenche plus aucun envoi mais reste
            // consultable/modifiable.
            $table->boolean('active')->default(true);

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminder_templates');
    }
};
