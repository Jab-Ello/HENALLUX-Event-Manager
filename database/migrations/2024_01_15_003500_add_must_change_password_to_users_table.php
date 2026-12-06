<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ajoute un indicateur "doit changer son mot de passe à la prochaine
 * connexion", utilisé pour forcer le compte administrateur créé
 * automatiquement par AdminUserSeeder (admin@henallux.be / password,
 * un mot de passe par défaut documenté publiquement) à en choisir un
 * nouveau avant de pouvoir utiliser le reste de l'application — voir
 * App\Http\Middleware\EnsureUserHasChangedDefaultPassword.
 *
 * Toujours false pour tout autre compte (auto-inscription, création admin,
 * SSO Keycloak) : ces comptes n'ont jamais de mot de passe par défaut
 * connu (mot de passe choisi par l'intéressé, ou aléatoire et jamais
 * communiqué en clair — voir ProfesseurService).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('must_change_password')->default(false)->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('must_change_password');
        });
    }
};
