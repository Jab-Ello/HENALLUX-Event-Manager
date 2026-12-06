<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Historique des sauvegardes de donnees declenchees depuis la page de
        // configuration du site (voir App\Services\BackupService). Chaque
        // ligne decrit un fichier JSON pose sur le disque "local" (voir
        // storage/app/backups) ; le fichier lui-meme n'est jamais stocke en
        // base, seulement ses metadonnees.
        Schema::create('backups', function (Blueprint $table) {
            $table->id();

            $table->string('filename');
            // Chemin relatif au disque "local" (storage/app/...).
            $table->string('path');
            $table->unsignedBigInteger('size_bytes');
            $table->unsignedInteger('tables_count');
            $table->unsignedBigInteger('rows_count');

            // Nullable : une sauvegarde future declenchee par le planificateur
            // (hors perimetre actuel) n'aurait pas d'admin a l'origine.
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('backups');
    }
};
