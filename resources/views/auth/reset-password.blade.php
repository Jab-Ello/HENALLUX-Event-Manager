@extends('layouts.guest')

@section('title', 'Choisir un mot de passe')
@section('subtitle', 'Choisissez votre mot de passe pour accéder à la plateforme')

@section('content')

@if( env('APP_URL') == 'http://localhost:8000')
    <form method="POST" action="{{ route('password.update') }}">
@else
    <form method="POST" action="{{ 'https' . substr(route('password.update'),4) }}">
@endif

        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="field">
            <label for="email">Adresse e-mail</label>
            <input type="email" id="email" name="email" value="{{ old('email', $email) }}" required autofocus>
            @error('email')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div class="field">
            <label for="password">Nouveau mot de passe</label>
            <input type="password" id="password" name="password" required>
            @error('password')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div class="field">
            <label for="password_confirmation">Confirmer le mot de passe</label>
            <input type="password" id="password_confirmation" name="password_confirmation" required>
        </div>
        <button type="submit" class="btn btn-block">Enregistrer</button>
    </form>
@endsection
