<?php

use App\Http\Middleware\EnsureUserHasChangedDefaultPassword;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\EnsureUserIsProfesseur;
use App\Http\Middleware\SetSecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use RootInc\LaravelSaml2Middleware\Saml2;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'professeur' => EnsureUserIsProfesseur::class,
            // Middleware du paquet rootinc (protege une route par une
            // connexion SAML) : non utilise ici, les routes de l'appli
            // restent protegees par "auth"/"admin"/"professeur" -- declare
            // pour rester conforme a la procedure d'installation du paquet.
            'saml2' => Saml2::class,
        ]);

        // Appliqué à toute réponse : en-têtes de sécurité génériques
        // (anti-clickjacking, etc.) - voir la classe pour le détail de
        // chaque en-tête.
        $middleware->append(SetSecurityHeaders::class);

        // Bloque l'accès au reste de l'application tant qu'un compte marqué
        // "doit changer son mot de passe par défaut" (voir AdminUserSeeder)
        // n'en a pas choisi un nouveau. Sans effet pour tout autre compte
        // (drapeau à false par défaut) - voir la classe pour le détail.
        $middleware->appendToGroup('web', EnsureUserHasChangedDefaultPassword::class);

        // Adresse(s) IP du reverse proxy a qui faire confiance pour les
        // en-tetes X-Forwarded-* (utile derriere un hebergeur comme Render,
        // qui termine le HTTPS avant de transmettre la requete en HTTP a
        // l'application - sans ceci, Laravel croit que la requete est en
        // HTTP et genere des liens/redirections casses).
        //
        // Vide par defaut (aucun proxy de confiance) : c'est le bon reglage
        // quand Nginx/PHP-FPM (ou le conteneur Docker fourni) fait
        // directement face au visiteur, ce qui est le cas du deploiement sur
        // le reseau de l'ecole - voir le guide de mise en ligne. AVEC '*'
        // (valeur precedente, pensee uniquement pour Render), n'importe quel
        // visiteur peut usurper son adresse IP (Request::ip()) via un
        // en-tete X-Forwarded-For arbitraire et ainsi contourner les limites
        // de tentatives de connexion (throttle) - ne jamais reutiliser cette
        // valeur sans un vrai proxy connu devant l'application. Si un
        // reverse proxy est un jour place devant l'application, renseigner
        // TRUSTED_PROXIES dans .env avec sa ou ses adresses IP reelles
        // (jamais '*').
        $trustedProxies = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('TRUSTED_PROXIES', ''))
        )));

        if ($trustedProxies !== []) {
            $middleware->trustProxies(at: $trustedProxies, headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO);
        }

        // Connexion SSO SAML2 (paquet rootinc/laravel-saml2-middleware, voir
        // config/saml2.php et Auth\KeycloakSamlController) : le navigateur de
        // l'utilisateur POSTe la reponse SAML de Keycloak directement vers
        // /login/saml2callback (et /logout/saml2callback au retour d'une
        // deconnexion) sans jeton CSRF de cette application -- l'authenticite
        // est garantie par la signature SAML verifiee avec le certificat de
        // l'IdP, pas par le CSRF de Laravel.
        $middleware->validateCsrfTokens(except: [
            'login/saml2callback',
            'logout/saml2callback',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
