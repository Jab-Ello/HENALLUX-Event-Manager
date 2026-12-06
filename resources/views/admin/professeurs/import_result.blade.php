@extends('layouts.app')

@section('title', "Résultat de l'import")

@section('content')
    @include('partials.breadcrumb', ['items' => [
        ['label' => 'Professeurs', 'url' => route('admin.professeurs.index')],
        ['label' => 'Import'],
    ]])
    <div class="page-header"><h1>Résultat de l'import</h1></div>

    <div class="stat-row">
        <div class="stat-card">
            <div class="value" style="color: var(--success);">{{ count($created) }}</div>
            <div class="label">Compte(s) créé(s)</div>
        </div>
        <div class="stat-card">
            <div class="value" style="color: var(--danger);">{{ count($importErrors) }}</div>
            <div class="label">Ligne(s) en erreur</div>
        </div>
        <div class="stat-card">
            <div class="value">{{ count($domainsCreated) }}</div>
            <div class="label">Domaine(s) créé(s) automatiquement</div>
        </div>
    </div>

    @if (! empty($domainsCreated))
        <div class="alert alert-info">
            @include('partials.icon', ['name' => 'building'])
            <span>Domaines créés automatiquement : {{ implode(', ', $domainsCreated) }}</span>
        </div>
    @endif

    @if (! empty($created))
        <div class="card">
            <div class="card__header"><h2>Comptes créés</h2></div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Professeur</th>
                            <th>E-mail</th>
                            <th>Domaine</th>
                            <th>Charge</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($created as $user)
                            <tr>
                                <td class="cell-primary">{{ $user->full_name }}</td>
                                <td class="cell-muted">{{ $user->email }}</td>
                                <td class="cell-muted">{{ $user->domain?->name }}</td>
                                <td class="cell-muted">{{ $user->workload_label }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <p class="hint">Chaque nouveau compte pourra se connecter avec son compte de l'école (SSO) (aucun mot de passe local à définir).</p>
    @endif

    @if (! empty($importErrors))
        <div class="card">
            <div class="card__header"><h2>Lignes ignorées</h2></div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Ligne</th>
                            <th>Raison</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($importErrors as $error)
                            <tr>
                                <td class="cell-muted">{{ $error['line'] }}</td>
                                <td>{{ $error['reason'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="actions">
        <a href="{{ route('admin.professeurs.index') }}" class="btn">Voir les professeurs</a>
        <a href="{{ route('admin.professeurs.import.create') }}" class="btn btn-secondary">Importer un autre fichier</a>
    </div>
@endsection
