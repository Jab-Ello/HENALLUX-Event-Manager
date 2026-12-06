<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * La charge de travail ne se compte plus en heures (voir
     * App\Services\WorkloadService) mais en NOMBRE D'ÉVÈNEMENTS : un
     * évènement vaut toujours "1", quelle que soit sa durée réelle. La durée
     * d'un évènement (et donc les heures comptabilisées par inscription)
     * n'ont plus de raison d'être.
     */
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropColumn('hours_counted');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('duration_hours');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->decimal('duration_hours', 5, 2)->default(1);
        });

        Schema::table('registrations', function (Blueprint $table) {
            $table->decimal('hours_counted', 5, 2)->default(0);
        });
    }
};
