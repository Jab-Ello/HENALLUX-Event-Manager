<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * En-têtes de réponse HTTP de sécurité générique, appliqués à toutes les
 * réponses (voir bootstrap/app.php). L'application n'a pas de raison
 * légitime d'être affichée dans un <iframe> ni de charger des ressources
 * cross-origin arbitraires, donc ces protections n'ont aucun effet de bord
 * fonctionnel connu.
 */
class SetSecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Empêche l'application d'être chargée dans un <iframe> sur un autre
        // site (protection contre le "clickjacking" : un attaquant qui
        // superposerait une page invisible par-dessus un bouton admin réel,
        // ex: "Lancer une sauvegarde" ou "Supprimer ce compte").
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Content-Security-Policy', "frame-ancestors 'none'");

        // Empêche le navigateur de deviner ("sniffer") un type de contenu
        // différent de celui declaré par le serveur.
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // Limite les informations envoyées à un site externe lorsqu'un lien
        // de cette application est suivi (n'envoie jamais l'URL complète,
        // qui pourrait contenir un jeton de réinitialisation de mot de passe).
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Indique au navigateur de ne plus jamais revenir en HTTP simple sur
        // ce site pendant un an (et sur ses sous-domaines) une fois qu'il l'a
        // vu en HTTPS : empêche un retour accidentel (ou forcé par un
        // attaquant sur le réseau) vers une version non chiffrée après la
        // mise en ligne. Uniquement en production et uniquement si la
        // requête est déjà en HTTPS - sinon annoncer ceci en développement
        // local (HTTP simple, voir demarrer.bat) bloquerait l'accès au site
        // dans le navigateur jusqu'à effacement manuel du cache HSTS.
        if (app()->environment('production') && $request->secure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
