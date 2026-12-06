<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Le bareme des charges de travail (voir App\Services\WorkloadService)
     * passe des heures au NOMBRE D'ÉVÈNEMENTS requis par palier :
     *   - 10/10eme            => 4 evenements
     *   - entre 5/10 et 10/10 => 3 evenements
     *   - 5/10eme             => 2 evenements
     *   - moins de 5/10eme    => 1 evenement tous les 2 ans (cycle bisannuel,
     *     inchange)
     *
     * Table recreee de zero (plutot que d'alterer les colonnes existantes) :
     * plus simple et plus sur que de renommer/retyper des colonnes decimales
     * en entiers sur SQLite, pour une table de reglages qui ne contient de
     * toute facon qu'une seule ligne.
     */
    public function up(): void
    {
        Schema::dropIfExists('workload_settings');

        Schema::create('workload_settings', function (Blueprint $table) {
            $table->id();

            $table->unsignedTinyInteger('tier_full_events')->default(4); // 10/10eme
            $table->unsignedTinyInteger('tier_upper_events')->default(3); // entre 5/10eme et 10/10eme
            $table->unsignedTinyInteger('tier_half_events')->default(2); // 5/10eme
            $table->unsignedTinyInteger('tier_biennial_events')->default(1); // moins de 5/10eme (cycle de 2 ans)

            $table->timestamps();
        });

        DB::table('workload_settings')->insert([
            'tier_full_events' => 4,
            'tier_upper_events' => 3,
            'tier_half_events' => 2,
            'tier_biennial_events' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('workload_settings');

        Schema::create('workload_settings', function (Blueprint $table) {
            $table->id();
            $table->decimal('hours_per_day', 4, 2)->default(8.00);
            $table->decimal('tier_full_hours', 5, 2)->default(16.00);
            $table->decimal('tier_upper_hours', 5, 2)->default(12.00);
            $table->decimal('tier_half_hours', 5, 2)->default(8.00);
            $table->decimal('tier_biennial_hours', 5, 2)->default(8.00);
            $table->timestamps();
        });

        DB::table('workload_settings')->insert([
            'hours_per_day' => 8.00,
            'tier_full_hours' => 16.00,
            'tier_upper_hours' => 12.00,
            'tier_half_hours' => 8.00,
            'tier_biennial_hours' => 8.00,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
