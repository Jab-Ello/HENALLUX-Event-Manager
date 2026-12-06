<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Table "singleton" : une seule ligne existe jamais (voir MailSetting
        // et MailSettingsService). Configuration SMTP geree depuis l'interface
        // admin plutot que le fichier .env, pour pouvoir changer de serveur
        // mail (ex: passer du driver "log" au serveur Office 365 de l'ecole)
        // sans avoir a redeployer l'application.
        Schema::create('mail_settings', function (Blueprint $table) {
            $table->id();

            $table->string('smtp_host')->nullable();
            $table->unsignedInteger('smtp_port')->nullable();
            $table->string('smtp_username')->nullable();
            // Stocke chiffre (cast "encrypted" sur le modele).
            $table->text('smtp_password')->nullable();
            $table->string('smtp_encryption')->nullable();

            $table->string('from_address')->nullable();
            $table->string('from_name')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_settings');
    }
};
