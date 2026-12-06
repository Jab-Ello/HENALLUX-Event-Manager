@extends('layouts.guest')

@section('title', 'Connexion')
@section('subtitle', 'Connectez-vous pour accéder à la plateforme')

@section('content')
    <a href="{{ route('sso.keycloak.redirect') }}" class="btn btn-block">Connexion via mail HENALLUX</a>
@endsection
