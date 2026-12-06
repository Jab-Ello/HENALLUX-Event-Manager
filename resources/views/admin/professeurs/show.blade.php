@extends('layouts.app')

@section('title', $professeur->full_name)

@section('content')
    @include('partials.breadcrumb', ['items' => [
        ['label' => 'Professeurs', 'url' => route('admin.professeurs.index')],
        ['label' => $professeur->full_name],
    ]])

    <div class="page-header">
        <div style="display:flex; align-items:center; gap:0.9rem;">
            <div class="avatar" style="width:44px; height:44px; font-size:0.95rem;">{{ $professeur->initials }}</div>
            <div>
                <h1 style="margin-bottom:0.2rem;">{{ $professeur->full_name }}</h1>
                <p class="subtitle" style="margin:0;">{{ $professeur->email }} &middot; {{ $professeur->role->label() }} @if($professeur->domain) &middot; {{ $professeur->domain->name }} @endif @if($professeur->section) &middot; {{ $professeur->section->name }} @endif</p>
            </div>
        </div>
        <a href="{{ route('admin.professeurs.edit', $professeur) }}" class="btn btn-secondary">Modifier</a>
    </div>

    @if ($summary)
        <div class="stat-row">
            <div class="stat-card">
                <div class="value">{{ $summary['required_events'] }}</div>
                <div class="label">Évènements requis ({{ $summary['period']['label'] }})</div>
            </div>
            <div class="stat-card">
                <div class="value">{{ $summary['events_count'] }}</div>
                <div class="label">Évènements suivis</div>
            </div>
            <div class="stat-card">
                <div class="value">{{ $summary['remaining_events'] }}</div>
                <div class="label">Évènements restants</div>
            </div>
            <div class="stat-card">
                <div class="stat-card__top" style="margin-bottom:0;">
                    <span class="{{ $summary['status']->badgeClass() }}">{{ $summary['status']->label() }}</span>
                </div>
                <div class="label" style="margin-top:0.5rem;">Charge : {{ $professeur->workload_label }}</div>
            </div>
        </div>
    @endif

    <div class="card">
        <div class="card__header"><h2>Inscriptions</h2></div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Évènement</th>
                        <th>Date</th>
                        <th>Créneaux</th>
                        <th>Compte pour</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($professeur->registrations as $registration)
                        <tr>
                            <td><a href="{{ route('admin.evenements.show', $registration->event) }}" class="cell-primary">{{ $registration->event->name }}</a></td>
                            <td class="cell-muted">{{ $registration->event->event_date->translatedFormat('d M Y H:i') }}</td>
                            <td class="cell-muted">{{ $registration->timeSlots->map(fn ($slot) => $slot->display_label)->implode(', ') ?: '—' }}</td>
                            <td class="cell-muted">{{ $registration->isActive() ? $registration->countedEvents().' évèn.' : '—' }}</td>
                            <td><span class="badge {{ $registration->isActive() ? 'badge-success' : 'badge-neutral' }}">{{ $registration->status->label() }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="empty-state">
                                    @include('partials.icon', ['name' => 'calendar'])
                                    <p>Aucune inscription pour le moment.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
