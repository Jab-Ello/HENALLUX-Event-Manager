@extends('layouts.guest')

@section('title', 'Connexion administrateur')
@section('subtitle', 'Accès réservé aux comptes administrateur')

@section('content')

@if( env('APP_URL') == 'http://localhost:8000')
    <form method="POST" action="{{ route('admin.login.store') }}">
@else
    <form method="POST" action="{{ 'https' . substr(route('admin.login.store'),4) }}">
@endif

        @csrf
        <div class="field">
            <label for="email">Adresse e-mail</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus placeholder="admin@henallux.be">
            @error('email')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div class="field">
            <label for="password">Mot de passe</label>
            <input type="password" id="password" name="password" required>
            @error('password')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div class="field checkbox-field">
            <input type="checkbox" id="remember" name="remember">
            <label for="remember" style="margin: 0; font-weight: 400;">Se souvenir de moi</label>
        </div>
        <button type="submit" class="btn btn-block">Se connecter</button>
    </form>

    <p style="margin-top: 1.25rem; text-align: center; font-size: 0.88rem;">
        <a href="{{ route('password.request') }}">Mot de passe oublié ?</a>
    </p>
@endsection
