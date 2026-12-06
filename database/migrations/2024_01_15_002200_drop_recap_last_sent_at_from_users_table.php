<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Le recapitulatif annuel (AnnualRecapMail/RecapService) est supprime :
     * il peut etre recree, si besoin, comme un gabarit de mail personnalise
     * (MailTemplate) cible sur "tous les professeurs actifs", au choix
     * manuel ou automatique/recurrent.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('recap_last_sent_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('recap_last_sent_at')->nullable();
        });
    }
};
