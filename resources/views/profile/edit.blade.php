@extends('layouts.app')

@section('title', 'Mon profil')

@section('content')
    <div class="page-header">
        <h1>Mon profil</h1>
    </div>

    <div class="card" style="max-width: 560px;">

    @if( env('APP_URL') == 'http://localhost:8000')
        <form method="POST" action="{{ route('profile.update') }}">
    @else
        <form method="POST" action="{{ 'https' . substr(route('profile.update'),4) }}">
    @endif

            @csrf
            @method('PUT')

            <div class="form-section-title">Identité</div>

            <div class="form-row">
                <div class="field">
                    <label for="first_name">Prénom</label>
                    <input type="text" id="first_name" name="first_name" value="{{ old('first_name', $user->first_name) }}" required autofocus>
                    @error('first_name')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div class="field">
                    <label for="last_name">Nom</label>
                    <input type="text" id="last_name" name="last_name" value="{{ old('last_name', $user->last_name) }}" required>
                    @error('last_name')<p class="error">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="field">
                <label>Adresse e-mail</label>
                <input type="email" value="{{ $user->email }}" disabled>
                <p class="hint">Contactez un administrateur pour modifier votre adresse e-mail.</p>
            </div>

            <div class="form-row">
                <div class="field">
                    <label>Rôle</label>
                    <input type="text" value="{{ $user->role->label() }}" disabled>
                </div>
                @if ($user->domain)
                    <div class="field">
                        <label>Domaine</label>
                        <input type="text" value="{{ $user->domain->name }}" disabled>
                    </div>
                @endif
            </div>

            @if ($user->isAdmin())
                <div class="form-section-title">Mot de passe</div>
                <p class="hint" style="margin-top: -0.5rem;">Laissez ces champs vides si vous ne souhaitez pas changer de mot de passe.</p>

                <div class="field">
                    <label for="current_password">Mot de passe actuel</label>
                    <input type="password" id="current_password" name="current_password" autocomplete="current-password">
                    @error('current_password')<p class="error">{{ $message }}</p>@enderror
                </div>

                <div class="form-row">
                    <div class="field">
                        <label for="password">Nouveau mot de passe</label>
                        <input type="password" id="password" name="password" autocomplete="new-password">
                        @error('password')<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <div class="field">
                        <label for="password_confirmation">Confirmer le nouveau mot de passe</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password">
                    </div>
                </div>
            @else
                <p class="hint">Connexion via le compte de l'école (SSO) — aucun mot de passe local à gérer ici.</p>
            @endif

            <div class="actions">
                <button type="submit" class="btn">Enregistrer</button>
            </div>
        </form>
    </div>
@endsection
