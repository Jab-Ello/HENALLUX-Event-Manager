<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Table "singleton" : une seule ligne existe jamais (voir SiteSetting
        // et SiteSettingsService), meme principe que mail_settings. Permet a
        // un admin de personnaliser le nom affiche de l'application (titre,
        // en-tete, pied des mails...) depuis l'interface plutot que via la
        // variable d'environnement APP_NAME, qui necessite un redeploiement.
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();

            // Vide/absent = on retombe sur config('app.name') (donc APP_NAME).
            $table->string('site_name')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};
