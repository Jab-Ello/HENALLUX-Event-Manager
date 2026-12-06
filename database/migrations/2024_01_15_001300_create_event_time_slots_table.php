<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_time_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();

            // Libelle facultatif affiche au professeur (ex: "Matinee"). A
            // defaut, l'heure de debut/fin suffit a distinguer les creneaux.
            $table->string('label')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_time_slots');
    }
};
