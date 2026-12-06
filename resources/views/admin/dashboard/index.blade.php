@extends('layouts.app')

@section('title', 'Tableau de bord')

@section('content')
    <div class="page-header">
        <h1>Tableau de bord</h1>
        <a href="{{ route('admin.evenements.create') }}" class="btn">@include('partials.icon', ['name' => 'plus']) Nouvel évènement</a>
    </div>

    <div class="stat-row">
        <div class="stat-card">
            <div class="stat-card__top">
                <div class="value">{{ $upcomingEventsCount }}</div>
                <div class="icon-badge">@include('partials.icon', ['name' => 'calendar'])</div>
            </div>
            <div class="label">Évènements à venir ({{ $totalEvents }} au total)</div>
        </div>
        <div class="stat-card">
            <div class="stat-card__top">
                <div class="value">{{ $totalProfesseurs }}</div>
                <div class="icon-badge">@include('partials.icon', ['name' => 'users'])</div>
            </div>
            <div class="label">Professeurs actifs</div>
        </div>
        <div class="stat-card">
            <div class="stat-card__top">
                <div class="value">{{ $complianceRate !== null ? $complianceRate.'%' : '—' }}</div>
                <div class="icon-badge">@include('partials.icon', ['name' => 'check-circle'])</div>
            </div>
            <div class="label">{{ $compliantCount }} professeur(s) en règle sur {{ $totalProfesseurs }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-card__top">
                <div class="value">{{ $notStartedCount }}</div>
                <div class="icon-badge">@include('partials.icon', ['name' => 'alert-triangle'])</div>
            </div>
            <div class="label">Aucune inscription pour le moment</div>
        </div>
    </div>

    <div class="grid-2">
        <div>
            <div class="card">
                <div class="card__header">
                    <h2>Prochains évènements</h2>
                    <a href="{{ route('admin.evenements.index') }}" class="btn btn-secondary btn-sm">Voir tout @include('partials.icon', ['name' => 'chevron-right'])</a>
                </div>

                @if ($upcomingEvents->isEmpty())
                    <div class="empty-state">
                        @include('partials.icon', ['name' => 'calendar'])
                        <p>Aucun évènement à venir. Créez-en un pour commencer.</p>
                    </div>
                @else
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Évènement</th>
                                    <th>Domaine</th>
                                    <th>Date</th>
                                    <th>Inscrits</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($upcomingEvents as $event)
                                    <tr>
                                        <td class="cell-primary">{{ $event->name }}</td>
                                        <td>@include('partials.event-domain-badges', ['event' => $event])</td>
                                        <td class="cell-muted">{{ $event->event_date->translatedFormat('d M Y H:i') }}</td>
                                        <td class="cell-muted">{{ $event->active_registrations_count }}</td>
                                        <td class="text-right"><a href="{{ route('admin.evenements.show', $event) }}" class="btn btn-secondary btn-sm">Gérer</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="card">
                <div class="card__header"><h2>Inscriptions bientôt clôturées</h2></div>

                @if ($closingSoon->isEmpty())
                    <p class="muted" style="margin:0;">Rien à signaler pour le moment.</p>
                @else
                    <ul class="list-clean">
                        @foreach ($closingSoon as $event)
                            <li style="display:flex; align-items:center; justify-content:space-between; gap:1rem;">
                                <div>
                                    <div class="cell-primary">{{ $event->name }}</div>
                                    <div class="cell-muted" style="font-size:0.82rem; display:flex; align-items:center; gap:0.4rem; flex-wrap:wrap;">
                                        @include('partials.event-domain-badges', ['event' => $event])
                                        <span>&middot; clôture le {{ $event->registration_deadline->translatedFormat('d M Y H:i') }}</span>
                                    </div>
                                </div>
                                <a href="{{ route('admin.evenements.show', $event) }}" class="btn btn-secondary btn-sm">Voir</a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>

        <div>
            <div class="card">
                <div class="card__header"><h2>Professeurs à relancer</h2></div>

                @if ($professeursNeedingAttention->isEmpty())
                    <div class="empty-state" style="padding: 1.5rem 1rem;">
                        @include('partials.icon', ['name' => 'check-circle'])
                        <p>Tous les professeurs sont en règle !</p>
                    </div>
                @else
                    <ul class="list-clean">
                        @foreach ($professeursNeedingAttention as $row)
                            <li style="display:flex; align-items:center; justify-content:space-between; gap:0.75rem;">
                                <div class="avatar-name">
                                    <div class="avatar">{{ $row['user']->initials }}</div>
                                    <div>
                                        <div class="cell-primary" style="font-size: 0.88rem;">{{ $row['user']->full_name }}</div>
                                        <div class="cell-muted" style="font-size: 0.78rem;">{{ $row['user']->domain?->name }}</div>
                                    </div>
                                </div>
                                <span class="{{ $row['summary']['status']->badgeClass() }}">{{ $row['summary']['status']->label() }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <div style="margin-top: 1rem;">
                        <a href="{{ route('admin.professeurs.index') }}" class="btn btn-secondary btn-sm">Voir tous les professeurs @include('partials.icon', ['name' => 'chevron-right'])</a>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
