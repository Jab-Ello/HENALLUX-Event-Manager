<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * Auto-service : chaque utilisateur peut modifier son propre nom ; seul un
 * administrateur peut aussi y changer son mot de passe (seul compte pouvant
 * encore se connecter par mot de passe, voir routes/web.php -- un professeur
 * se connecte exclusivement via SSO Keycloak). La gestion des comptes
 * (création, rôle, domaine, charge...) reste dans Admin\ProfesseurController.
 */
class ProfileController extends Controller
{
    public function edit(): View
    {
        return view('profile.edit', ['user' => auth()->user()]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->update([
            'first_name' => $request->validated('first_name'),
            'last_name' => $request->validated('last_name'),
        ]);

        // Reserve a l'admin (seul compte pouvant encore se connecter par mot
        // de passe) : le formulaire masque deja ces champs pour un
        // professeur (voir profile/edit.blade.php) -- ce garde-fou couvre
        // aussi une soumission directe du formulaire. De toute facon, un
        // professeur ne pourrait jamais renseigner "current_password"
        // correctement : son mot de passe est une valeur aleatoire jamais
        // communiquee (voir ProfesseurService).
        if ($request->filled('password') && $user->isAdmin()) {
            // Efface aussi le drapeau "doit changer son mot de passe par
            // défaut" (voir App\Http\Middleware\EnsureUserHasChangedDefaultPassword)
            // : un nouveau mot de passe vient d'être choisi par l'intéressé,
            // ce compte n'utilise donc plus un mot de passe par défaut connu.
            $user->update([
                'password' => Hash::make($request->validated('password')),
                'must_change_password' => false,
            ]);
        }

        return back()->with('status', 'Profil mis à jour.');
    }
}
