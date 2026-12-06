<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->foreignId('event_time_slot_id')->nullable()->after('event_id')
                ->constrained('event_time_slots')->nullOnDelete();
            $table->foreignId('event_stand_id')->nullable()->after('event_time_slot_id')
                ->constrained('event_stands')->nullOnDelete();

            // Frequentation constatee, renseignee facultativement par le
            // professeur lui-meme apres l'evenement (voir statistiques).
            $table->unsignedInteger('attendance_count')->nullable();
            $table->text('attendance_notes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('event_stand_id');
            $table->dropConstrainedForeignId('event_time_slot_id');
            $table->dropColumn(['attendance_count', 'attendance_notes']);
        });
    }
};
