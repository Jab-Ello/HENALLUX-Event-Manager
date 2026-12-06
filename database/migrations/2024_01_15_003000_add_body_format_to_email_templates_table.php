<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * L'editeur de template (voir resources/views/admin/mails/templates/_form.blade.php)
     * devient un editeur de texte enrichi (gras/italique/listes/liens/tableaux)
     * au lieu d'un simple <textarea> -- le corps stocke desormais du vrai
     * HTML plutot que du texte brut avec retours a la ligne simples.
     *
     * Tous les templates deja crees avant ce round ont un corps en texte brut
     * (rendu jusqu'ici via nl2br() a l'envoi, voir resources/views/emails/custom_template.blade.php)
     * -- on les marque explicitement "text" pour que leur rendu ne change pas
     * tant qu'un admin ne les rouvre pas dans le nouvel editeur (l'enregistrement,
     * meme sans modification, les bascule alors en "html" -- voir
     * App\Services\Automation\EmailTemplateService).
     */
    public function up(): void
    {
        Schema::table('email_templates', function (Blueprint $table) {
            $table->string('body_format')->default('html')->after('body');
        });

        DB::table('email_templates')->update(['body_format' => 'text']);
    }

    public function down(): void
    {
        Schema::table('email_templates', function (Blueprint $table) {
            $table->dropColumn('body_format');
        });
    }
};
