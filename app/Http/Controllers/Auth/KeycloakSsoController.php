<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\CompleteSsoProfileRequest;
use App\Models\Domain;
use App\Models\Section;
use App\Services\ProfesseurService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Throwable;

/**
 * Connexion "Se connecter avec le compte de l'école" (SSO Keycloak en SAML2,
 * paquet rootinc/laravel-saml2-middleware -- voir Auth\KeycloakSamlController
 * pour la reception de la reponse SAML et les regles metier : domaine
 * e-mail restreint, connexion directe d'un compte existant, mise en attente
 * d'une nouvelle identite).
 *
 * Depuis que la connexion publique n'accepte plus que ce SSO (voir
 * routes/web.php -- la connexion classique par mot de passe est reservee a
 * la route admin "secrete"), c'est l'UNIQUE point d'entree pour un professeur.
 *
 * Ce controleur ne fait plus que : (1) demarrer la connexion (redirect()) et
 * (2) finaliser le "profil metier" (domaine/section/charge -- la seule chose
 * que Keycloak ne connait pas) d'un nouveau compte (editProfile()/
 * storeProfile()), avant que le compte soit reellement cree
 * (App\Services\ProfesseurService::registerViaSso()).
 */
class KeycloakSsoController extends Controller
{
    public function __construct(private readonly ProfesseurService $professeurs)
    {
    }

    public function redirect(Request $request, KeycloakSamlController $saml): RedirectResponse
    {
        if (! $this->isConfigured()) {
            return redirect()->route('login')
                ->with('error', "La connexion via le compte de l'école n'est pas encore configurée. Contactez un administrateur.");
        }

        try {
            return $saml->saml2($request);
        } catch (Throwable $e) {
            // Reglages SAML invalides (URL/certificat mal formes...) : on
            // journalise le detail, l'utilisateur voit un message neutre.
            report($e);

            return redirect()->route('login')
                ->with('error', "La connexion via le compte de l'école est momentanément indisponible. Contactez un administrateur.");
        }
    }

    /**
     * Sans l'identite de l'IdP (voir config/saml2.php), la requete SAML ne
     * peut pas etre construite : mieux vaut un message clair qu'une erreur
     * 500. Le certificat (ou son empreinte) est indispensable : c'est lui qui
     * permet de verifier la signature de la reponse.
     */
    private function isConfigured(): bool
    {
        return filled(config('saml2.idp.entity_id'))
            && filled(config('saml2.idp.sso'))
            && (filled(config('saml2.idp.x509')) || filled(config('saml2.idp.cert_fingerprint')));
    }

    public function editProfile(Request $request): View|RedirectResponse
    {
        $identity = $request->session()->get(KeycloakSamlController::SESSION_KEY);

        if (! $identity) {
            return redirect()->route('login')
                ->with('error', 'Merci de vous connecter avec votre compte de l\'école avant de compléter votre profil.');
        }

        return view('auth.sso_complete_profile', [
            'identity' => $identity,
            'domains' => Domain::query()->orderBy('name')->get(),
            'sections' => Section::query()->orderBy('name')->get(),
        ]);
    }

    public function storeProfile(CompleteSsoProfileRequest $request): RedirectResponse
    {
        $identity = $request->session()->get(KeycloakSamlController::SESSION_KEY);

        if (! $identity) {
            return redirect()->route('login')
                ->with('error', 'Merci de vous connecter avec votre compte de l\'école avant de compléter votre profil.');
        }

        $user = $this->professeurs->registerViaSso($identity, $request->validated());

        $request->session()->forget(KeycloakSamlController::SESSION_KEY);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
}
