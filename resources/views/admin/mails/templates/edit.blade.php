@extends('layouts.app')

@section('title', 'Modifier le template')

@section('content')
    <div class="breadcrumb"><a href="{{ route('admin.mails.index') }}">Gestion des mails</a> / Modifier le template</div>
    <div class="page-header">
        <h1>Modifier "{{ $template->name }}"</h1>
        @if ($template->isUsedByAutomations())
            <p class="subtitle">Utilisé par {{ $template->usingAutomations()->count() }} automatisation(s) : les modifications s'appliquent à tous les envois futurs.</p>
        @endif
    </div>

    <div class="card">
        <form method="POST" action="{{ route('admin.mails.templates.update', $template) }}">

    @if( env('APP_URL') == 'http://localhost:8000')
        <form method="POST" action="{{ route('admin.mails.templates.update', $template) }}">
    @else
        <form method="POST" action="{{ 'https' . substr(route('admin.mails.templates.update', $template),4) }}">
    @endif

            @csrf
            @method('PUT')
            @include('admin.mails.templates._form')
            <div class="actions" style="margin-top: 1.5rem;">
                <button type="submit" class="btn">Enregistrer</button>
                <a href="{{ route('admin.mails.index') }}" class="btn btn-secondary">Annuler</a>
            </div>
        </form>
    </div>
@endsection
