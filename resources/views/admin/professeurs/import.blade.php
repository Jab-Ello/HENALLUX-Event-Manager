@extends('layouts.app')

@section('title', 'Importer des professeurs')

@section('content')
    @include('partials.breadcrumb', ['items' => [
        ['label' => 'Professeurs', 'url' => route('admin.professeurs.index')],
        ['label' => 'Import'],
    ]])
    <div class="page-header"><h1>Importer des professeurs depuis un fichier</h1></div>

    @if (! empty($fileError))
        <div class="alert alert-error">
            @include('partials.icon', ['name' => 'alert-triangle'])
            <span>{{ $fileError }}</span>
        </div>
    @endif

    <div class="grid-2">
        <div class="card">
            <div class="card__header"><h2>Fichier à importer</h2></div>

        @if( env('APP_URL') == 'http://localhost:8000')
            <form method="POST" action="{{ route('admin.professeurs.import.store') }}" enctype="multipart/form-data">
        @else
            <form method="POST" action="{{ 'https' . substr(route('admin.professeurs.import.store', $domain),4) }}" enctype="multipart/form-data">
        @endif

                @csrf
                <div class="dropzone">
                    @include('partials.icon', ['name' => 'upload'])
                    <p style="margin: 0 0 0.25rem;">Sélectionnez un fichier <strong>.xlsx</strong> ou <strong>.csv</strong></p>
                    <input type="file" name="file" accept=".xlsx,.csv,.txt" required>
                </div>
                @error('file')<p class="error">{{ $message }}</p>@enderror

                <div class="actions" style="margin-top: 1.25rem;">
                    <button type="submit" class="btn">@include('partials.icon', ['name' => 'upload']) Importer</button>
                    <a href="{{ route('admin.professeurs.index') }}" class="btn btn-secondary">Annuler</a>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="card__header"><h2>Format attendu</h2></div>
            <p class="hint" style="margin-top: 0;">La première ligne doit contenir les en-têtes de colonnes suivants (l'ordre n'a pas d'importance) :</p>
            <ul class="list-clean">
                <li><span class="placeholder-chip">Nom</span></li>
                <li><span class="placeholder-chip">Prénom</span></li>
                <li><span class="placeholder-chip">Domaine</span></li>
                <li><span class="placeholder-chip">Charge</span> <span class="cell-muted">(en dixième, ex: 10 ; 7,5 ; 5 ; 3)</span></li>
            </ul>
            <p class="hint">
                L'adresse e-mail est générée automatiquement (prénom.nom@{{ config('henallux.email_domain') }}) et un compte est créé pour chaque ligne ; la personne se connectera ensuite avec son compte de l'école (SSO).
                Un domaine mentionné dans le fichier mais inexistant dans la plateforme est créé automatiquement.
            </p>
            <p class="hint">Pour un fichier CSV, le séparateur (virgule ou point-virgule) est détecté automatiquement.</p>
        </div>
    </div>
@endsection
