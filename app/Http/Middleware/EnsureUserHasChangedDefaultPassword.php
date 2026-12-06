<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bloque tout accès (sauf "Mon profil" et la déconnexion) tant qu'un compte
 * marqué "must_change_password" n'a pas défini son propre mot de passe.
 *
 * Concerne aujourd'hui uniquement le compte administrateur créé
 * automatiquement par AdminUserSeeder (admin@henallux.be / password, un
 * mot de passe par défaut documenté publiquement dans README.md) : sans
 * ce garde-fou, ce compte reste utilisable avec son mot de passe d'origine
 * indéfiniment si personne ne pense à le changer.
 * App\Http\Controllers\ProfileController::update() efface le drapeau dès
 * qu'un nouveau mot de passe est enregistré.
 */
class EnsureUserHasChangedDefaultPassword
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->must_change_password) {
            return $next($request);
        }

        if ($request->routeIs('profile.edit', 'profile.update', 'logout')) {
            return $next($request);
        }

        return redirect()->route('profile.edit')
            ->with('error', 'Ce compte utilise encore son mot de passe par défaut : veuillez en choisir un nouveau avant de continuer.');
    }
}
