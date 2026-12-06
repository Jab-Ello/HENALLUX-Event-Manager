@extends('layouts.app')

@section('title', 'Modifier l\'automatisation')

@section('content')
    <div class="breadcrumb"><a href="{{ route('admin.mails.index') }}">Gestion des mails</a> / Modifier l'automatisation</div>
    <div class="page-header">
        <h1>Modifier "{{ $automation->name }}"</h1>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('admin.mails.automatisations.update', $automation) }}">

    @if( env('APP_URL') == 'http://localhost:8000')
        <form method="POST" action="{{ route('admin.mails.automatisations.update', $automation) }}">
    @else
        <form method="POST" action="{{ 'https' . substr(route('admin.mails.automatisations.update', $automation),4) }}">
    @endif

            @csrf
            @method('PUT')
            @include('admin.mails.automations._form')
            <div class="actions" style="margin-top: 1.5rem;">
                <button type="submit" class="btn">Enregistrer</button>
                <a href="{{ route('admin.mails.index') }}" class="btn btn-secondary">Annuler</a>
            </div>
        </form>
    </div>
@endsection
