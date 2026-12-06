<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            // Nombre maximum d'inscriptions actives sur l'evenement (facultatif -
            // null = illimite). Sert de plafond au max_profs de chaque stand (voir
            // App\Http\Requests\Admin\StoreEventStandRequest) et alimente le tag
            // "Complet" (voir App\Models\Event::isFull()).
            $table->unsignedInteger('max_registrations')->nullable()->after('registration_deadline');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('max_registrations');
        });
    }
};
