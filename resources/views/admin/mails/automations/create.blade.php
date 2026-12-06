@extends('layouts.app')

@section('title', 'Nouvelle automatisation')

@section('content')
    <div class="breadcrumb"><a href="{{ route('admin.mails.index') }}">Gestion des mails</a> / Nouvelle automatisation</div>
    <div class="page-header">
        <h1>Nouvelle automatisation</h1>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('admin.mails.automatisations.store') }}">

    @if( env('APP_URL') == 'http://localhost:8000')
        <form method="POST" action="{{ route('admin.mails.automatisations.store') }}">
    @else
        <form method="POST" action="{{ 'https' . substr(route('admin.mails.automatisations.store'),4) }}">
    @endif

            @csrf
            @include('admin.mails.automations._form')
            <div class="actions" style="margin-top: 1.5rem;">
                <button type="submit" class="btn">Créer la règle</button>
                <a href="{{ route('admin.mails.index') }}" class="btn btn-secondary">Annuler</a>
            </div>
        </form>
    </div>
@endsection
