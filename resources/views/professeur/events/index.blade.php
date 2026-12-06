@extends('layouts.app')

@section('title', 'Mes évènements')

@section('content')
    <div class="page-header">
        <h1>Mes évènements</h1>
    </div>

    <div class="stat-row">
        <div class="stat-card">
            <div class="stat-card__top">
                <div class="icon-badge">@include('partials.icon', ['name' => 'clock'])</div>
            </div>
            <div class="value">{{ $summary['required_events'] }}</div>
            <div class="label">Évènements requis ({{ $summary['period']['label'] }})</div>
        </div>
        <div class="stat-card">
            <div class="stat-card__top">
                <div class="icon-badge">@include('partials.icon', ['name' => 'check-circle'])</div>
            </div>
            <div class="value">{{ $summary['events_count'] }}</div>
            <div class="label">Évènements suivis</div>
        </div>
        <div class="stat-card">
            <div class="stat-card__top">
                <div class="icon-badge">@include('partials.icon', ['name' => 'calendar'])</div>
            </div>
            <div class="value">{{ $summary['remaining_events'] }}</div>
            <div class="label">Évènements restants</div>
        </div>
        <div class="stat-card">
            <div class="stat-card__top" style="margin-bottom:0;">
                <span class="{{ $summary['status']->badgeClass() }}">{{ $summary['status']->label() }}</span>
            </div>
            <div class="label" style="margin-top:0.5rem;">Mon statut</div>
        </div>
    </div>

    <div class="alert alert-info">
        @include('partials.icon', ['name' => 'alert-triangle'])
        <span>Vous pouvez vous inscrire à plus d'évènements que nécessaire, mais pas à moins. Un évènement sans créneau compte pour 1 ; s'il propose des créneaux horaires, chaque créneau choisi compte pour 1. Seul un administrateur peut annuler une inscription.</span>
    </div>

    {{--
        Un refus d'inscription depuis cette liste (inscriptions fermees entre-
        temps, deja inscrit...) revient ici, ou aucun champ de formulaire
        n'affiche l'erreur : sans ce bloc, le professeur ne voyait que le
        message generique de partials.flash, sans la raison du refus.
    --}}
    @if ($errors->any())
        <div class="alert alert-error">
            @include('partials.icon', ['name' => 'alert-triangle'])
            <div>
                @foreach ($errors->all() as $message)
                    <div>{{ $message }}</div>
                @endforeach
            </div>
        </div>
    @endif

    {{--
        table-stack : quand la carte est trop etroite (mobile, petit ecran),
        chaque ligne devient une carte (cellules empilees, precedees de leur
        data-label) au lieu d'un tableau qui deborde et cache les colonnes
        Statut et Action (voir public/css/app.css).
    --}}
    <div class="card">
        <div class="table-wrap table-wrap--stackable">
            <table class="table-stack">
                <thead>
                    <tr>
                        @include('partials.sortable-th', ['column' => 'nom', 'label' => 'Évènement', 'sort' => $sort, 'direction' => $direction])
                        <th>Domaine</th>
                        @include('partials.sortable-th', ['column' => 'date', 'label' => 'Date', 'sort' => $sort, 'direction' => $direction])
                        @include('partials.sortable-th', ['column' => 'limite', 'label' => "Date limite d'inscription", 'sort' => $sort, 'direction' => $direction])
                        <th>Statut</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($events as $event)
                        @php
                            $myRegistration = $myRegistrations->get($event->id);
                            $isRegistered = $myRegistration !== null;
                            $hasTimeSlots = $event->time_slots_count > 0;
                            $isOpen = $event->registrationsCurrentlyOpen();
                            // Complet : plus d'inscription possible pour un professeur pas encore inscrit
                            // (celui qui l'est garde sa place et peut toujours ajouter des créneaux).
                            $canRegister = ! $isRegistered && $isOpen && ! $event->isFull();
                        @endphp
                        @if ($loop->index === $firstPastIndex)
                            <tr class="table-group-row">
                                <td colspan="6">Évènements passés</td>
                            </tr>
                        @endif
                        <tr>
                            <td><a href="{{ route('professeur.events.show', $event) }}" class="cell-primary">{{ $event->name }}</a></td>
                            <td data-label="Domaine">@include('partials.event-domain-badges', ['event' => $event])</td>
                            <td class="cell-muted" data-label="Date">{{ $event->event_date->translatedFormat('d M Y H:i') }}</td>
                            <td class="cell-muted" data-label="Date limite">{{ $event->registration_deadline?->translatedFormat('d M Y H:i') ?? '—' }}</td>
                            <td data-label="Statut">
                                @if ($isRegistered)
                                    <span class="badge badge-success">Inscrit</span>
                                    @if ($myRegistration->timeSlotsCount() > 0)
                                        <span class="cell-muted" style="font-size:0.78rem;">{{ $myRegistration->timeSlotsCount() }}/{{ $event->time_slots_count }} créneau(x)</span>
                                    @endif
                                @elseif (! $isOpen)
                                    <span class="badge badge-neutral">Inscriptions fermées</span>
                                @elseif ($event->isFull())
                                    <span class="badge badge-danger">Complet</span>
                                @else
                                    <span class="badge badge-warning">Non inscrit</span>
                                @endif
                            </td>
                            <td class="text-right">
                                @if ($canRegister && $hasTimeSlots)
                                    {{-- Créneaux à choisir (un ou plusieurs, ou toute la journée) : sur la fiche de l'évènement. --}}
                                    <a href="{{ route('professeur.events.show', $event) }}" class="btn btn-sm">Choisir mes créneaux</a>
                                @elseif ($canRegister)

                                @if( env('APP_URL') == 'http://localhost:8000')
                                    <form method="POST" action="{{ route('professeur.registrations.store', $event) }}" class="inline">
                                @else
                                    <form method="POST" action="{{ 'https' . substr(route('professeur.registrations.store', $event),4) }}" class="inline">
                                @endif

                                        @csrf
                                        <button type="submit" class="btn btn-sm">S'inscrire</button>
                                    </form>
                                @else
                                    <a href="{{ route('professeur.events.show', $event) }}" class="btn btn-secondary btn-sm">Détails</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="empty-state">
                                    @include('partials.icon', ['name' => 'calendar'])
                                    <p>Aucun évènement disponible pour le moment.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
