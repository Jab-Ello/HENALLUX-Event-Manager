@extends('layouts.app')

@section('title', 'Statistiques')

@section('content')
    <div class="page-header">
        <h1>Statistiques</h1>
    </div>

    <p class="hint" style="margin-top: -0.5rem;">Chiffres dérivés des évènements et inscriptions existants. La fréquentation est facultative : elle n'est disponible que si les professeurs inscrits l'ont renseignée après l'évènement.</p>

    <div class="stat-row">
        <div class="stat-card">
            <div class="stat-card__top">
                <div class="value">{{ $totals['events_count'] }}</div>
                <div class="icon-badge">@include('partials.icon', ['name' => 'calendar'])</div>
            </div>
            <div class="label">Évènements ({{ $totals['upcoming_count'] }} à venir, {{ $totals['past_count'] }} passés)</div>
        </div>
        <div class="stat-card">
            <div class="stat-card__top">
                <div class="value">{{ $totals['active_registrations_count'] }}</div>
                <div class="icon-badge">@include('partials.icon', ['name' => 'users'])</div>
            </div>
            <div class="label">Inscriptions actives ({{ $totals['avg_registrations_per_event'] }} / évènement en moyenne)</div>
        </div>
        <div class="stat-card">
            <div class="stat-card__top">
                <div class="value">{{ $totals['cancellation_rate'] !== null ? $totals['cancellation_rate'].'%' : '—' }}</div>
                <div class="icon-badge">@include('partials.icon', ['name' => 'x'])</div>
            </div>
            <div class="label">{{ $totals['cancelled_registrations_count'] }} désinscription(s)</div>
        </div>
    </div>

    <div class="stat-row">
        <div class="stat-card">
            <div class="stat-card__top">
                <div class="value">{{ $attendance['total_attendance'] }}</div>
                <div class="icon-badge">@include('partials.icon', ['name' => 'chart-bar'])</div>
            </div>
            <div class="label">Personnes rencontrées (total déclaré)</div>
        </div>
        <div class="stat-card">
            <div class="stat-card__top">
                <div class="value">{{ $attendance['reporting_rate'] !== null ? $attendance['reporting_rate'].'%' : '—' }}</div>
                <div class="icon-badge">@include('partials.icon', ['name' => 'check-circle'])</div>
            </div>
            <div class="label">Taux de déclaration ({{ $attendance['reported_count'] }} / {{ $attendance['eligible_count'] }} inscriptions passées)</div>
        </div>
        <div class="stat-card">
            <div class="stat-card__top">
                <div class="value">{{ $totals['professeurs_count'] }}</div>
                <div class="icon-badge">@include('partials.icon', ['name' => 'user'])</div>
            </div>
            <div class="label">Professeurs au total</div>
        </div>
    </div>

    <div class="grid-2">
        <div>
            <div class="card">
                <div class="card__header"><h2>Par domaine</h2></div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Domaine</th>
                                <th>Professeurs</th>
                                <th>Évènements</th>
                                <th>Inscriptions</th>
                                <th>Évènements / prof.</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($perDomain as $row)
                                <tr>
                                    <td class="cell-primary">{{ $row['domain']->name }}</td>
                                    <td class="cell-muted">{{ $row['professeurs_count'] }}</td>
                                    <td class="cell-muted">{{ $row['events_count'] }}</td>
                                    <td class="cell-muted">{{ $row['active_registrations_count'] }}</td>
                                    <td class="cell-muted">{{ number_format($row['avg_registrations_per_professeur'], 1, ',', ' ') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="empty-state">Aucun domaine.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card__header"><h2>Par section</h2></div>
                @if ($perSection->isEmpty())
                    <p class="hint" style="margin:0;">Aucune section configurée. <a href="{{ route('admin.sections.index') }}">Gérer les sections</a></p>
                @else
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Section</th>
                                    <th>Domaine</th>
                                    <th>Professeurs</th>
                                    <th>Inscriptions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($perSection as $row)
                                    <tr>
                                        <td class="cell-primary">{{ $row['section']->name }}</td>
                                        <td><span class="badge badge-accent">{{ $row['section']->domain->name }}</span></td>
                                        <td class="cell-muted">{{ $row['professeurs_count'] }}</td>
                                        <td class="cell-muted">{{ $row['active_registrations_count'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="card">
                <div class="card__header">
                    <h2>Détail par évènement</h2>

                @if( env('APP_URL') == 'http://localhost:8000')
                    <form method="GET" action="{{ route('admin.statistics.index') }}" class="filters" style="margin:0;">
                @else
                    <form method="GET" action="{{ 'https' . substr(route('admin.statistics.index'),4) }}" class="filters" style="margin:0;">
                @endif

                        <div class="field" style="margin:0; min-width:auto;">
                            <label for="par_page" class="hint" style="margin-bottom:0.2rem;">Par page</label>
                            <select id="par_page" name="par_page" onchange="this.form.submit()">
                                @foreach ($eventsPerPageOptions as $option)
                                    <option value="{{ $option }}" @selected($eventsPerPage === $option)>{{ $option }}</option>
                                @endforeach
                            </select>
                        </div>
                    </form>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Évènement</th>
                                <th>Domaine</th>
                                <th>Date</th>
                                <th>Inscrits</th>
                                <th>Stands</th>
                                <th>Fréquentation</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($events as $row)
                                <tr>
                                    <td class="cell-primary">
                                        <a href="{{ route('admin.evenements.show', $row['event']) }}">{{ $row['event']->name }}</a>
                                    </td>
                                    <td>@include('partials.event-domain-badges', ['event' => $row['event']])</td>
                                    <td class="cell-muted">{{ $row['event']->event_date->translatedFormat('d M Y') }}</td>
                                    <td class="cell-muted">{{ $row['active_registrations_count'] }}</td>
                                    <td class="cell-muted">{{ $row['stands_count'] }}</td>
                                    <td class="cell-muted">
                                        @if (! $row['is_past'])
                                            <span class="hint">À venir</span>
                                        @elseif ($row['attendance_reported_count'] > 0)
                                            {{ $row['attendance_total'] }} pers. ({{ $row['attendance_reported_count'] }}/{{ $row['active_registrations_count'] }} déclaré(s))
                                        @else
                                            <span class="hint">Non renseignée</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="empty-state">Aucun évènement.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($events->hasPages())
                    <div class="two-col-actions" style="margin-top:1rem;">
                        <span class="hint" style="margin:0;">Page {{ $events->currentPage() }} sur {{ $events->lastPage() }} ({{ $events->total() }} évènement(s) au total)</span>
                        <div class="actions">
                            @if ($events->onFirstPage())
                                <span class="btn btn-secondary btn-sm" style="opacity:0.5; cursor:default;">Précédent</span>
                            @else
                                <a href="{{ $events->previousPageUrl() }}" class="btn btn-secondary btn-sm">Précédent</a>
                            @endif
                            @if ($events->hasMorePages())
                                <a href="{{ $events->nextPageUrl() }}" class="btn btn-secondary btn-sm">Suivant @include('partials.icon', ['name' => 'chevron-right'])</a>
                            @else
                                <span class="btn btn-secondary btn-sm" style="opacity:0.5; cursor:default;">Suivant</span>
                            @endif
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <div>
            <div class="card">
                <div class="card__header"><h2>Évènements les plus suivis</h2></div>
                @if ($topEvents->isEmpty())
                    <p class="hint" style="margin:0;">Aucun évènement pour le moment.</p>
                @else
                    <ul class="list-clean">
                        @foreach ($topEvents as $event)
                            <li style="display:flex; align-items:center; justify-content:space-between; gap:0.75rem;">
                                <div>
                                    <div class="cell-primary" style="font-size: 0.88rem;">{{ $event->name }}</div>
                                    <div class="cell-muted" style="font-size: 0.78rem; display:flex; gap:0.3rem; flex-wrap:wrap;">@include('partials.event-domain-badges', ['event' => $event])</div>
                                </div>
                                <span class="badge badge-neutral">{{ $event->active_registrations_count }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="card">
                <div class="card__header"><h2>Stands sous l'effectif minimum</h2></div>
                @if ($standsNeedingAttention->isEmpty())
                    <div class="empty-state" style="padding: 1.5rem 1rem;">
                        @include('partials.icon', ['name' => 'check-circle'])
                        <p>Tous les stands à venir ont leur effectif minimum.</p>
                    </div>
                @else
                    <ul class="list-clean">
                        @foreach ($standsNeedingAttention as $stand)
                            <li style="display:flex; align-items:center; justify-content:space-between; gap:0.75rem;">
                                <div>
                                    <div class="cell-primary" style="font-size: 0.88rem;">{{ $stand->name }}</div>
                                    <div class="cell-muted" style="font-size: 0.78rem;">{{ $stand->event->name }} &middot; {{ $stand->event->event_date->translatedFormat('d M Y') }}</div>
                                </div>
                                <span class="badge badge-danger">{{ $stand->active_registrations_count }}/{{ $stand->min_profs }} min.</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
@endsection
