<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Table "singleton" (une seule ligne, meme principe que site_settings
        // et mail_settings) : deplace le bareme des charges de travail -- qui
        // vivait en dur dans App\Services\WorkloadService (et etait seulement
        // documente, pas lu, dans config/henallux.php -- source du
        // "malentendu" entre heures et journees) -- vers un reglage modifiable
        // depuis l'interface admin (voir Admin\SiteSettingsController,
        // App\Services\WorkloadSettingsService).
        //
        // hours_per_day est la metrique de conversion "jours <-> heures"
        // utilisee partout (bareme ci-dessous, et aide a la saisie de la
        // charge d'un evenement sur son formulaire de creation/edition).
        Schema::create('workload_settings', function (Blueprint $table) {
            $table->id();

            $table->decimal('hours_per_day', 4, 2)->default(8.00);

            // Heures requises par palier de charge de travail (dixiemes) --
            // voir App\Services\WorkloadService::requiredHoursForTenths().
            // Les seuils eux-memes (>=10, >5, ==5, <5) restent des categories
            // metier fixes, codees dans WorkloadService ; seul le nombre
            // d'heures que chacune represente est configurable ici.
            $table->decimal('tier_full_hours', 5, 2)->default(16.00); // 10/10eme
            $table->decimal('tier_upper_hours', 5, 2)->default(12.00); // entre 5/10eme et 10/10eme
            $table->decimal('tier_half_hours', 5, 2)->default(8.00); // 5/10eme
            $table->decimal('tier_biennial_hours', 5, 2)->default(8.00); // moins de 5/10eme (cycle de 2 ans)

            $table->timestamps();
        });

        // Une ligne existe toujours : WorkloadSettingsService::current() n'a
        // ainsi jamais besoin de gerer une absence de reglages.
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

    public function down(): void
    {
        Schema::dropIfExists('workload_settings');
    }
};
