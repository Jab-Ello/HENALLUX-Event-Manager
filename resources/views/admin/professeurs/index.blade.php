@extends('layouts.app')

@section('title', 'Professeurs')

@section('content')
    <div class="page-header">
        <h1>Professeurs</h1>
        <div class="actions">
            <a href="{{ route('admin.professeurs.export') }}" class="btn btn-secondary">@include('partials.icon', ['name' => 'download']) Exporter (Excel)</a>
            <a href="{{ route('admin.professeurs.import.create') }}" class="btn btn-secondary">@include('partials.icon', ['name' => 'upload']) Importer</a>
            <a href="{{ route('admin.professeurs.create') }}" class="btn">@include('partials.icon', ['name' => 'plus']) Nouveau compte</a>
        </div>
    </div>

    <div class="stat-row">
        <div class="stat-card">
            <div class="stat-card__top">
                <div class="value">{{ $totalProfesseurs }}</div>
                <div class="icon-badge">@include('partials.icon', ['name' => 'users'])</div>
            </div>
            <div class="label">Professeurs</div>
        </div>
        <div class="stat-card">
            <div class="value" style="color: var(--success);">{{ $compliantCount }}</div>
            <div class="label">Charge respectée</div>
        </div>
        <div class="stat-card">
            <div class="value" style="color: var(--warning);">{{ $inProgressCount }}</div>
            <div class="label">À compléter</div>
        </div>
        <div class="stat-card">
            <div class="value" style="color: var(--danger);">{{ $notStartedCount }}</div>
            <div class="label">Aucune inscription</div>
        </div>
    </div>

@if( env('APP_URL') == 'http://localhost:8000')
    <form method="GET" action="{{ route('admin.professeurs.index') }}" class="filters">
@else
    <form method="GET" action="{{ 'https' . substr(route('admin.professeurs.index'),4) }}" class="filters">
@endif

        <div class="field">
            <label for="domaine">Domaine</label>
            <select id="domaine" name="domaine" onchange="this.form.submit()">
                <option value="">Tous les domaines</option>
                @foreach ($domains as $domain)
                    <option value="{{ $domain->id }}" @selected($selectedDomainId == $domain->id)>{{ $domain->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="section">Section</label>
            <select id="section" name="section" onchange="this.form.submit()">
                <option value="">Toutes les sections</option>
                @foreach ($sections->groupBy(fn ($section) => $section->domain->name) as $domainName => $domainSections)
                    <optgroup label="{{ $domainName }}">
                        @foreach ($domainSections as $section)
                            <option value="{{ $section->id }}" @selected($selectedSectionId == $section->id)>{{ $section->name }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="statut">Statut</label>
            <select id="statut" name="statut" onchange="this.form.submit()">
                <option value="">Tous les statuts</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected($selectedStatus === $status)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        @if ($selectedDomainId || $selectedSectionId || $selectedStatus)
            <a href="{{ route('admin.professeurs.index') }}" class="btn btn-secondary btn-sm">Réinitialiser</a>
        @endif
    </form>

    <div class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Professeur</th>
                        <th>Rôle</th>
                        <th>Domaine</th>
                        <th>Section</th>
                        <th>Charge</th>
                        <th>Requis</th>
                        <th>Inscrit</th>
                        <th>Statut</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        @php [$user, $summary] = [$row['user'], $row['summary']]; @endphp
                        <tr>
                            <td>
                                <a href="{{ route('admin.professeurs.show', $user) }}" class="avatar-name" style="color: inherit;">
                                    <div class="avatar">{{ $user->initials }}</div>
                                    <span class="cell-primary">{{ $user->full_name }}</span>
                                </a>
                            </td>
                            <td>
                                @if ($user->isAdmin())
                                    <span class="badge badge-accent">Admin</span>
                                @else
                                    <span class="badge badge-neutral">Professeur</span>
                                @endif
                            </td>
                            <td class="cell-muted">{{ $user->domain?->name ?? '—' }}</td>
                            <td class="cell-muted">{{ $user->section?->name ?? '—' }}</td>
                            <td class="cell-muted">{{ $user->workload_label }}</td>
                            @if ($summary)
                                <td class="cell-muted">{{ $summary['required_events'] }}</td>
                                <td class="cell-muted">{{ $summary['events_count'] }}</td>
                                <td><span class="{{ $summary['status']->badgeClass() }}">{{ $summary['status']->label() }}</span></td>
                            @else
                                <td class="faint">—</td>
                                <td class="faint">—</td>
                                <td class="faint">—</td>
                            @endif
                            <td class="text-right">
                                <div class="actions" style="justify-content: flex-end;">
                                    <a href="{{ route('admin.professeurs.edit', $user) }}" class="btn btn-secondary btn-sm">Modifier</a>

                                @if( env('APP_URL') == 'http://localhost:8000')
                                    <form method="POST" action="{{ route('admin.professeurs.destroy', $user) }}" class="inline" data-confirm="Supprimer ce compte ?">
                                @else
                                    <form method="POST" action="{{ 'https' . substr(route('admin.professeurs.destroy', $user),4) }}" class="inline" data-confirm="Supprimer ce compte ?">
                                @endif

                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="empty-state">Aucun professeur ne correspond a ces filtres.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
