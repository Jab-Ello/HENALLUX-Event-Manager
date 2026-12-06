<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Distingue un App\Models\EmailTemplate "systeme" (non supprimable depuis
 * l'admin, jamais rattache a une automatisation) d'un template de contenu
 * ordinaire -- voir EmailTemplate::isSystem()/SYSTEM_KEY_PASSWORD_RESET.
 *
 * Seed dans la meme migration le template "Reinitialisation de mot de passe
 * (systeme)" qui remplace l'ancien mail fige App\Mail\ResetPasswordMail
 * (supprime dans ce meme round) : desormais editable comme n'importe quel
 * autre template de contenu (voir Admin\EmailTemplateController), rendu par
 * App\Services\Automation\VariableRenderer avec les nouvelles variables
 * {{site_name}} et {{reset_url}}. Utilise a la fois pour le "mot de passe
 * oublie" public et pour l'e-mail d'invitation envoye a la creation d'un
 * compte professeur par l'admin (voir App\Models\User::sendPasswordResetNotification()
 * et App\Services\ProfesseurService::create(), qui passaient deja par le
 * meme mecanisme avant ce round).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('email_templates', function (Blueprint $table) {
            $table->string('system_key')->nullable()->unique()->after('id');
        });

        DB::table('email_templates')->insert([
            'system_key' => 'password_reset',
            'name' => 'Réinitialisation de mot de passe (système)',
            'subject' => 'Votre accès à {{site_name}}',
            'body' => '<p>Bonjour {{professor.first_name}},</p>'
                .'<p>Un compte vous a été créé (ou une réinitialisation de mot de passe a été demandée) sur {{site_name}}.</p>'
                .'<p><a href="{{reset_url}}">Choisir mon mot de passe</a></p>'
                .'<p style="color:#6b7280;font-size:0.85rem;">Ce lien expire dans 60 minutes. '
                ."Si vous n'êtes pas à l'origine de cette demande, vous pouvez ignorer cet e-mail.</p>",
            'body_format' => 'html',
            'created_by' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::table('email_templates', function (Blueprint $table) {
            $table->dropColumn('system_key');
        });
    }
};
