{{--
    Mise en page de TOUTES les pages d'erreur HTTP (403, 404, 419, 500...) :
    les vues d'erreur du framework (vendor/.../Exceptions/views/403.blade.php,
    etc.) etendent "errors::minimal", et ce fichier remplace celui du
    framework. Sans lui, un professeur qui tombait sur une page interdite ne
    voyait qu'un "403 | THIS ACTION IS UNAUTHORIZED." en anglais, sans aucun
    lien pour revenir dans l'application.

    Volontairement autonome (pas de session, pas de partials.flash) : elle
    doit pouvoir s'afficher meme quand l'application est en erreur (500) ou
    en maintenance (503).
--}}
@php
    $code = (int) trim($__env->yieldContent('code'));

    [$title, $message] = match ($code) {
        401 => ['Connexion requise', 'Vous devez être connecté(e) pour accéder à cette page.'],
        403 => ['Accès refusé', "Vous n'avez pas l'autorisation d'accéder à cette page."],
        404 => ['Page introuvable', "La page demandée n'existe pas ou a été déplacée."],
        419 => ['Session expirée', 'Votre session a expiré. Rechargez la page, puis réessayez.'],
        429 => ['Trop de requêtes', 'Trop de requêtes en peu de temps. Patientez quelques instants avant de réessayer.'],
        500 => ['Erreur du serveur', "Une erreur inattendue s'est produite. Réessayez dans quelques instants."],
        503 => ['Service indisponible', "Le site est momentanément indisponible (maintenance). Réessayez dans quelques instants."],
        default => ['Erreur', "Une erreur inattendue s'est produite. Réessayez dans quelques instants."],
    };

    // Un refus explicite de l'application (ex: abort(403, 'Réservé aux
    // administrateurs.')) est affiché tel quel ; le message par défaut du
    // framework, en anglais, est remplacé par le texte ci-dessus. Les autres
    // codes n'affichent jamais le message technique de l'exception (un 404
    // de modèle introuvable contient par exemple le nom de la classe).
    if ($code === 403 && isset($exception)) {
        $customMessage = trim((string) $exception->getMessage());

        if ($customMessage !== '' && ! in_array($customMessage, ['This action is unauthorized.', 'Forbidden', 'Unauthorized.'], true)) {
            $message = $customMessage;
        }
    }

    // Lien absolu, en https hors local (meme principe que les formulaires de
    // l'application), sans risquer un "httpss://" si l'URL l'est deja.
    $homeUrl = env('APP_URL') == 'http://localhost:8000'
        ? url('/')
        : 'https://'.preg_replace('#^https?://#', '', url('/'));
@endphp
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} - {{ config('app.name') }}</title>
    @if (env('APP_URL') == 'http://localhost:8000')
        <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @else
        <link rel="stylesheet" href='https://events.henallux.be/css/app.css' />
    @endif
</head>
<body>
    <div class="auth-shell" role="main">
        <div class="auth-card error-card">
            <div class="error-card__code">{{ $code ?: 'Erreur' }}</div>
            <h1>{{ $title }}</h1>
            <p class="subtitle">{{ $message }}</p>
            <a href="{{ $homeUrl }}" class="btn btn-block">Retour à l'accueil</a>
        </div>
    </div>
</body>
</html>
