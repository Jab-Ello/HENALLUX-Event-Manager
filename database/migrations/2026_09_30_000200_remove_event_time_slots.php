<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Suppression complète des "tranches horaires" (App\Models\EventTimeSlot) :
     * un évènement n'a plus d'horaire détaillé ni de découpage en créneaux, il
     * compte pour "1" dans le nombre d'évènements du professeur inscrit, quel
     * que soit le moment auquel il se déroule.
     */
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('event_time_slot_id');
        });

        Schema::dropIfExists('event_time_slots');
    }

    public function down(): void
    {
        Schema::create('event_time_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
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
};
