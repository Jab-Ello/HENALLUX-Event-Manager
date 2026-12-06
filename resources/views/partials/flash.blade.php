@if (session('status'))
    <div class="alert alert-success">
        @include('partials.icon', ['name' => 'check-circle'])
        <div>{{ session('status') }}</div>
    </div>
@endif

{{--
    Flash "error" ponctuel (une seule ligne, ex: refus de suppression d'un
    template systeme dans Admin\EmailTemplateController, echec de connexion
    Keycloak dans Auth\KeycloakSsoController) -- distinct du bloc
    "$errors" ci-dessous, qui liste les erreurs de VALIDATION d'un formulaire.
--}}
@if (session('error'))
    <div class="alert alert-error">
        @include('partials.icon', ['name' => 'alert-triangle'])
        <div>{{ session('error') }}</div>
    </div>
@endif

{{--
    Un seul message generique ici (jamais le detail champ par champ) : le
    detail est toujours affiche juste sous le champ concerne via @error()
    dans chaque formulaire. Repeter le texte exact ici aussi ferait doublonner
    chaque erreur a l'ecran.
--}}
@if ($errors->any())
    <div class="alert alert-error">
        @include('partials.icon', ['name' => 'alert-triangle'])
        <div>{{ $errors->count() > 1 ? 'Merci de corriger les erreurs ci-dessous avant de continuer.' : "Merci de corriger l'erreur ci-dessous avant de continuer." }}</div>
    </div>
@endif
