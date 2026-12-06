<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * L'ancien systeme de templates (App\Models\MailTemplate) est remplace
     * par App\Models\EmailTemplate + App\Models\Automation (voir la
     * migration precedente, qui copie toutes les donnees existantes avant
     * cette suppression -- rien n'est perdu).
     */
    public function up(): void
    {
        Schema::dropIfExists('mail_template_recipients');
        Schema::dropIfExists('mail_template_addresses');
        Schema::dropIfExists('mail_template_sends');
        Schema::dropIfExists('mail_templates');
    }

    public function down(): void
    {
        // Recree uniquement le schema (les donnees restent dans
        // email_templates/automations, deja migrees) -- une restauration
        // complete de l'ancien systeme n'est pas prise en charge.
        Schema::create('mail_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('subject');
            $table->text('body');
            $table->string('send_mode')->default('manual');
            $table->string('target_type')->nullable();
            $table->foreignId('target_event_id')->nullable()->constrained('events')->nullOnDelete();
            $table->string('trigger_type')->nullable();
            $table->dateTime('scheduled_at')->nullable();
            $table->string('recurrence_interval')->nullable();
            $table->time('recurrence_time')->nullable();
            $table->unsignedTinyInteger('recurrence_day_of_week')->nullable();
            $table->unsignedTinyInteger('recurrence_day_of_month')->nullable();
            $table->unsignedInteger('delay_value')->nullable();
            $table->string('delay_unit')->nullable();
            $table->boolean('active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('mail_template_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mail_template_id')->constrained('mail_templates')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['mail_template_id', 'user_id']);
        });

        Schema::create('mail_template_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mail_template_id')->constrained('mail_templates')->cascadeOnDelete();
            $table->string('email');
            $table->string('label')->nullable();
            $table->timestamps();
        });

        Schema::create('mail_template_sends', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mail_template_id')->constrained('mail_templates')->cascadeOnDelete();
            $table->foreignId('event_id')->nullable()->constrained('events')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('trigger');
            $table->unsignedInteger('recipients_count')->default(0);
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('sent_at');
            $table->timestamps();
            $table->index(['mail_template_id', 'event_id']);
        });
    }
};
