@extends('layouts.guest')

@section('title', 'Mot de passe oublié')
@section('subtitle', 'Indiquez votre adresse e-mail HENALLUX pour recevoir un lien de réinitialisation')

@section('content')

@if( env('APP_URL') == 'http://localhost:8000')
    <form method="POST" action="{{ route('password.email') }}">
@else
    <form method="POST" action="{{ 'https' . substr(route('password.email'), 4) }}">
@endif

        @csrf
        <div class="field">
            <label for="email">Adresse e-mail</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>
            @error('email')<p class="error">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="btn btn-block">Envoyer le lien</button>
    </form>

    <p style="margin-top: 1.25rem; text-align: center; font-size: 0.88rem;">
        <a href="{{ route('admin.login') }}">&larr; Retour à la connexion</a>
    </p>
@endsection
