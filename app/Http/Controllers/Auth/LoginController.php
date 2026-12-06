<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Deux points d'entree distincts partagent ce controleur :
 * - create()/store() servaient auparavant a la connexion classique publique
 *   (par mot de passe) ; store() reste utilise, mais desormais uniquement
 *   depuis la route admin "secrete" (voir routes/web.php, prefixe
 *   config('henallux.admin_login_path')) -- create() sert la nouvelle page
 *   publique /connexion, exclusivement SSO Keycloak (voir auth.login).
 * - adminCreate() sert la page de connexion classique (identifiant/mot de
 *   passe) de cette route admin "secrete" (voir auth.admin-login).
 */
class LoginController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function adminCreate()
    {
        return view('auth.admin-login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Identifiants incorrects.',
            ]);
        }

        // Cette route n'est plus accessible que via le prefixe admin
        // "secret" (voir routes/web.php) : la connexion classique par mot de
        // passe est reservee aux administrateurs, tout le reste passe par le
        // SSO Keycloak (voir Auth\KeycloakSsoController). Un compte non-admin
        // qui connaitrait malgre tout ce mot de passe (ex: ancien compte
        // cree avant ce round) est donc refuse ici, avec le meme message
        // generique qu'un mot de passe incorrect (pas d'information sur la
        // raison exacte du refus).
        if (! Auth::user()->isAdmin()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'Identifiants incorrects.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Ferme toujours la session de l'application. Si elle avait ete ouverte
     * via le SSO de l'ecole, renvoie ensuite vers la deconnexion Keycloak :
     * sans cela, la session Keycloak restait ouverte et "Se connecter avec le
     * compte de l'ecole" reconnectait aussitot, sans aucun mot de passe (ex:
     * sur un PC partage). Keycloak renvoie ensuite vers /logout/saml2callback
     * (voir KeycloakSamlController::logoutcallback()), puis vers la connexion.
     */
    public function destroy(Request $request, KeycloakSamlController $saml): RedirectResponse
    {
        $ssoLogoutUrl = $saml->ssoLogoutUrl($request);

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $ssoLogoutUrl !== null
            ? redirect()->away($ssoLogoutUrl)
            : redirect()->route('login');
    }
}
