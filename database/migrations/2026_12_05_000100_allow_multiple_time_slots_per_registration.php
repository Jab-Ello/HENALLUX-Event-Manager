<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Un professeur peut desormais s'inscrire a PLUSIEURS tranches horaires
     * d'un meme evenement (voire a "toute la journee"), et chaque tranche
     * compte pour 1 evenement dans sa charge (voir
     * App\Models\Registration::countedEvents()). On garde UNE inscription par
     * professeur et par evenement (stand, frequentation, desinscription, mails
     * automatiques restent rattaches a la personne), et on lui associe ses
     * creneaux via une table de liaison, a la place de l'ancienne colonne
     * registrations.event_time_slot_id (un seul creneau possible).
     *
     * Ordre volontaire : creation de la table de liaison, recopie du creneau
     * existant de chaque inscription, PUIS suppression de l'ancienne colonne
     * -- les donnees sont deja copiees si cette derniere etape echoue.
     */
    public function up(): void
    {
        Schema::create('registration_time_slot', function (Blueprint $table) {
            $table->foreignId('registration_id')->constrained('registrations')->cascadeOnDelete();
            $table->foreignId('event_time_slot_id')->constrained('event_time_slots')->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['registration_id', 'event_time_slot_id']);
        });

        $now = now();

        DB::table('registrations')
            ->whereNotNull('event_time_slot_id')
            ->orderBy('id')
            ->select(['id', 'event_time_slot_id'])
            ->chunk(500, function ($registrations) use ($now) {
                DB::table('registration_time_slot')->insert($registrations->map(fn ($registration) => [
                    'registration_id' => $registration->id,
                    'event_time_slot_id' => $registration->event_time_slot_id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all());
            });

        Schema::table('registrations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('event_time_slot_id');
        });
    }

    /**
     * Retour a un seul creneau par inscription : on conserve le premier
     * creneau (dans l'ordre horaire) de chaque inscription.
     */
    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->foreignId('event_time_slot_id')->nullable()->after('event_id')
                ->constrained('event_time_slots')->nullOnDelete();
        });

        $firstSlots = DB::table('registration_time_slot')
            ->join('event_time_slots', 'event_time_slots.id', '=', 'registration_time_slot.event_time_slot_id')
            ->orderBy('event_time_slots.starts_at')
            ->get(['registration_time_slot.registration_id', 'registration_time_slot.event_time_slot_id'])
            ->unique('registration_id');

        foreach ($firstSlots as $link) {
            DB::table('registrations')
                ->where('id', $link->registration_id)
                ->update(['event_time_slot_id' => $link->event_time_slot_id]);
        }

        Schema::dropIfExists('registration_time_slot');
    }
};
