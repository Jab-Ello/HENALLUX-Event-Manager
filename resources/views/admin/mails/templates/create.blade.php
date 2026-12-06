@extends('layouts.app')

@section('title', 'Nouveau template')

@section('content')
    <div class="breadcrumb"><a href="{{ route('admin.mails.index') }}">Gestion des mails</a> / Nouveau template</div>
    <div class="page-header">
        <h1>Nouveau template de contenu</h1>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('admin.mails.templates.store') }}">

    @if( env('APP_URL') == 'http://localhost:8000')
        <form method="POST" action="{{ route('admin.mails.templates.store') }}">
    @else
        <form method="POST" action="{{'https' . substr(route('admin.mails.templates.store'),4)}}">
    @endif

            @csrf
            @include('admin.mails.templates._form')
            <div class="actions" style="margin-top: 1.5rem;">
                <button type="submit" class="btn">Créer le template</button>
                <a href="{{ route('admin.mails.index') }}" class="btn btn-secondary">Annuler</a>
            </div>
        </form>
    </div>
@endsection
