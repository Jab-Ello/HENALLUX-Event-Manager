<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use OneLogin\Saml2\Error as SamlError;
use OneLogin\Saml2\ValidationError as SamlValidationError;
use RootInc\LaravelSaml2Middleware\Saml2;
use Throwable;

/**
 * Point d'entree SAML2 de la connexion SSO Keycloak de l'ecole, base sur le
 * paquet rootinc/laravel-saml2-middleware (embarque dans packages/ car son
 * depot GitHub n'existe plus -- voir composer.json "repositories" et
 * README.md).
 *
 * Le paquet fait tout le travail protocolaire (requete SAML, verification de
 * la signature de la reponse, metadonnees, deconnexion) mais, tel quel, son
 * success() se contente de rediriger vers "/" : personne n'est connecte a
 * l'application. Cette classe le surcharge pour appliquer les regles metier
 * de la plateforme :
 * - domaine e-mail restreint (henallux.email_domain, meme regle que
 *   App\Rules\HenalluxEmail), verifie cote serveur quelle que soit la
 *   configuration cote Keycloak ;
 * - compte deja cree/importe par un admin : connexion directe, aucun doublon ;
 * - aucun compte : l'identite SAML (deja verifiee) est mise en attente en
 *   session le temps que la personne complete son "profil metier" (domaine/
 *   section/charge) -- voir Auth\KeycloakSsoController::editProfile()/
 *   storeProfile() puis App\Services\ProfesseurService::registerViaSso().
 *   Toujours role professeur : les comptes admin restent crees a la main.
 */
class KeycloakSamlController extends Saml2
{
    /**
     * Cle de session portant l'identite SAML deja verifiee, en attente de
     * complement de profil.
     */
    public const SESSION_KEY = 'sso.pending_identity';

    private const GENERIC_ERROR = 'La connexion SSO a échoué ou a été annulée. Veuillez réessayer.';

    /**
     * Saml2::saml2callback() laisse remonter les exceptions de la bibliotheque
     * SAML (corps absent ou mal forme, ex: un POST quelconque sur cette URL
     * publique) : on les traite comme n'importe quel echec de connexion plutot
     * que de renvoyer une erreur 500.
     */
    public function saml2callback(Request $request)
    {
        try {
            return parent::saml2callback($request);
        } catch (SamlError|SamlValidationError $e) {
            return $this->fail($request, [$e->getMessage()]);
        }
    }

    /**
     * Meme principe que saml2callback(), avec en plus une protection : un
     * message de deconnexion absent ou invalide ne doit PAS fermer la session
     * (sinon n'importe quel lien/requete vers cette URL deconnecterait un
     * utilisateur).
     */
    public function logoutcallback(Request $request)
    {
        try {
            return parent::logoutcallback($request);
        } catch (SamlError|SamlValidationError $e) {
            $this->logoutfail($request, [$e->getMessage()]);

            // Deja deconnecte localement (cas normal : LoginController::destroy()
            // ferme la session AVANT de passer par Keycloak) : rien a signaler,
            // meme si la reponse de Keycloak n'a pas pu etre lue.
            if (! Auth::check()) {
                return redirect()->route('login');
            }

            return $this->loginError(self::GENERIC_ERROR);
        }
    }

    /**
     * URL de deconnexion unique (SLO) de Keycloak a laquelle renvoyer
     * l'utilisateur apres sa deconnexion locale (voir
     * LoginController::destroy()), ou null si :
     * - sa session n'a pas ete ouverte via le SSO (ex: administrateur connecte
     *   par mot de passe) -- '_rootinc_saml2_id' est pose par
     *   Saml2::saml2callback() a la connexion SSO ;
     * - l'URL SLO de l'IdP n'est pas configuree (SAML2_IDP_SLO) ;
     * - la requete SAML ne peut pas etre construite (reglages invalides).
     * Dans tous ces cas, la deconnexion reste au moins locale.
     *
     * A appeler AVANT d'invalider la session (elle y lit '_rootinc_saml2_id').
     */
    public function ssoLogoutUrl(Request $request): ?string
    {
        if (! $request->session()->has('_rootinc_saml2_id') || blank(config('saml2.idp.slo'))) {
            return null;
        }

        try {
            return $this->getLogoutUrl();
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    /**
     * Appele par Saml2::saml2callback() une fois la reponse SAML validee
     * (signature comprise). $profile = attributs de l'assertion, au format
     * ['nom_attribut' => ['valeur', ...]].
     */
    protected function success(Request $request, $token, $profile)
    {
        return $this->signIn($request, (array) $profile, (string) $token);
    }

    public function signIn(Request $request, array $attributes, string $nameId = ''): RedirectResponse
    {
        $email = strtolower((string) $this->firstAttribute($attributes, 'email'));

        // Repli sur le NameID uniquement s'il ressemble a une adresse (le
        // format "persistent" par defaut est un identifiant opaque).
        if ($email === '' && str_contains($nameId, '@')) {
            $email = strtolower(trim($nameId));
        }

        if ($email === '') {
            // Noms d'attributs recus (jamais leurs valeurs) pour aider a
            // corriger le mapping -- voir config/henallux.php "saml_attributes".
            logger()->warning('saml2.email_not_found', ['attributes' => array_keys($attributes)]);

            return $this->loginError("L'adresse e-mail n'a pas été transmise par le compte de l'école. Contactez un administrateur.");
        }

        $domain = strtolower((string) config('henallux.email_domain', 'henallux.be'));

        if (! str_ends_with($email, '@'.$domain)) {
            return $this->loginError("La connexion SSO est réservée aux adresses @{$domain}.");
        }

        $existing = User::query()->where('email', $email)->first();

        if ($existing) {
            $request->session()->forget(self::SESSION_KEY);
            Auth::login($existing);
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'));
        }

        $request->session()->put(self::SESSION_KEY, [
            'email' => $email,
            'first_name' => $this->firstAttribute($attributes, 'first_name') ?? '—',
            'last_name' => $this->firstAttribute($attributes, 'last_name') ?? '—',
        ]);

        return redirect()->route('sso.complete-profile');
    }

    /**
     * Le paquet renvoie par defaut le detail brut des erreurs SAML a
     * l'ecran : on le garde dans les logs et on affiche un message neutre.
     */
    protected function fail(Request $request, array $errors)
    {
        logger()->warning('saml2.callback_failed', ['errors' => array_values(array_filter($errors))]);

        return $this->loginError(self::GENERIC_ERROR);
    }

    /**
     * Le paquet ignore la valeur de retour et enchaine sur logoutsuccess() :
     * on se contente donc de journaliser (jamais d'affichage a l'ecran).
     */
    protected function logoutfail(Request $request, array $errors)
    {
        logger()->warning('saml2.logout_failed', ['errors' => array_values(array_filter($errors))]);
    }

    /**
     * Retour de Keycloak apres une deconnexion : on ferme aussi la session
     * Laravel (le paquet ne gere que sa propre cle de session).
     */
    protected function logoutsuccess(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function loginError(string $message): RedirectResponse
    {
        return redirect()->route('login')->with('error', $message);
    }

    /**
     * Essaie plusieurs noms d'attribut candidats (voir
     * config('henallux.saml_attributes') : le nom exact depend du "mapper"
     * SAML configure cote Keycloak de l'ecole) et renvoie la premiere valeur
     * non vide trouvee dans l'assertion.
     */
    private function firstAttribute(array $attributes, string $field): ?string
    {
        foreach (config("henallux.saml_attributes.{$field}", []) as $candidate) {
            $value = $attributes[$candidate][0] ?? null;

            if (filled($value)) {
                return trim((string) $value);
            }
        }

        return null;
    }
}
