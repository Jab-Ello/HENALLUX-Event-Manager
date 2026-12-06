@extends('layouts.app')

@section('title', 'Évènements')

@section('content')
    <div class="page-header">
        <h1>Évènements</h1>
        <a href="{{ route('admin.evenements.create') }}" class="btn">@include('partials.icon', ['name' => 'plus']) Nouvel évènement</a>
    </div>

    <div class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        @include('partials.sortable-th', ['column' => 'nom', 'label' => 'Évènement', 'sort' => $sort, 'direction' => $direction])
                        @include('partials.sortable-th', ['column' => 'domaine', 'label' => 'Domaine', 'sort' => $sort, 'direction' => $direction])
                        @include('partials.sortable-th', ['column' => 'date', 'label' => 'Date', 'sort' => $sort, 'direction' => $direction])
                        @include('partials.sortable-th', ['column' => 'inscrits', 'label' => 'Inscrits', 'sort' => $sort, 'direction' => $direction])
                        <th>Inscriptions</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($events as $event)
                        <tr>
                            <td><a href="{{ route('admin.evenements.show', $event) }}" class="cell-primary">{{ $event->name }}</a></td>
                            <td>@include('partials.event-domain-badges', ['event' => $event])</td>
                            <td class="cell-muted">{{ $event->event_date->translatedFormat('d M Y H:i') }}</td>
                            <td class="cell-muted">{{ $event->active_registrations_count }}</td>
                            <td>
                                @if ($event->isFull())
                                    <span class="badge badge-danger">Complet</span>
                                @elseif ($event->registrationsCurrentlyOpen())
                                    <span class="badge badge-success">Ouvertes</span>
                                @else
                                    <span class="badge badge-neutral">Fermées</span>
                                @endif
                            </td>
                            <td class="text-right">
                                <a href="{{ route('admin.evenements.show', $event) }}" class="btn btn-secondary btn-sm">Gérer</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <div class="empty-state">
                                    @include('partials.icon', ['name' => 'calendar'])
                                    <p>Aucun évènement pour le moment.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
