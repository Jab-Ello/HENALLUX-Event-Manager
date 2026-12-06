<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Renseigne uniquement pour un envoi declenche par un "bloc" evenementiel
     * (on_registration, on_cancellation, on_workload_complete) : le
     * destinataire y est toujours un professeur unique et precis, plutot
     * qu'un public calcule via MailTemplateTargetType -- voir
     * MailTemplateService::fireEventTrigger().
     */
    public function up(): void
    {
        Schema::table('mail_template_sends', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('event_id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('mail_template_sends', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
