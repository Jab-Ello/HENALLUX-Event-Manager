<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Retour des "tranches horaires" (App\Models\EventTimeSlot), supprimees
     * lors du passage au comptage de la charge en nombre d'evenements (voir
     * remove_event_time_slots). A la difference de l'ancienne version, aucune
     * duree n'est plus deduite d'un creneau (la charge ne se compte plus en
     * heures) : ce ne sont plus que des options d'horaire parmi lesquelles un
     * professeur choisit en s'inscrivant, chaque choix comptant de la meme
     * facon (1 evenement) pour sa charge.
     */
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

        Schema::table('registrations', function (Blueprint $table) {
            $table->foreignId('event_time_slot_id')->nullable()->after('event_id')
                ->constrained('event_time_slots')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('event_time_slot_id');
        });

        Schema::dropIfExists('event_time_slots');
    }
};
