<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gabarits de mail personnalises (voir App\Models\MailTemplate),
     * complementaires aux gabarits de rappel (reminder_templates, inchanges) :
     * permettent d'envoyer un contenu libre a differents publics (tous les
     * profs inscrits, ceux d'un evenement precis, une selection de profs, ou
     * des adresses e-mail libres), a la demande ou automatiquement.
     *
     * Toutes les colonnes de ciblage/declenchement sont nullables car un seul
     * sous-ensemble s'applique selon send_mode/target_type/trigger_type :
     * - send_mode = manual  : target_type et trigger_type restent nuls, le
     *   public est choisi a chaque envoi (voir MailTemplateController::send).
     * - send_mode = automatic + target_type = event : target_event_id peut
     *   rester nul pour "tous les evenements a venir" (uniquement autorise
     *   avec trigger_type = before_event, comme les rappels).
     * - trigger_type = fixed_datetime : scheduled_at.
     * - trigger_type = recurring : recurrence_interval + recurrence_time (+
     *   recurrence_day_of_week pour weekly, recurrence_day_of_month pour
     *   monthly).
     * - trigger_type = before_event : delay_value + delay_unit (memes unites
     *   que ReminderTemplate, voir App\Enums\ReminderDelayUnit).
     */
    public function up(): void
    {
        Schema::create('mail_templates', function (Blueprint $table) {
            $table->id();

            // Libelle interne (liste admin), distinct de l'objet du mail.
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

            // Un gabarit inactif ne declenche plus d'envoi automatique et ne
            // peut plus etre envoye manuellement, mais reste consultable.
            $table->boolean('active')->default(true);

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mail_templates');
    }
};
