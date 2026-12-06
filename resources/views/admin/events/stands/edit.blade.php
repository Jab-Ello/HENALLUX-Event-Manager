@extends('layouts.app')

@section('title', 'Modifier le stand')

@section('content')
    @include('partials.breadcrumb', ['items' => [
        ['label' => 'Évènements', 'url' => route('admin.evenements.index')],
        ['label' => $event->name, 'url' => route('admin.evenements.show', $event)],
        ['label' => 'Modifier le stand'],
    ]])
    <div class="page-header"><h1>Modifier "{{ $stand->name }}"</h1></div>

    <div class="card" style="max-width: 640px;">
    @if( env('APP_URL') == 'http://localhost:8000')
        <form method="POST" action="{{ route('admin.evenements.stands.update', [$event, $stand]) }}">
    @else
        <form method="POST" action="{{ 'https' . substr(route('admin.evenements.stands.update', [$event, $stand]),4) }}">
    @endif
            @csrf
            @method('PUT')
            @include('admin.events.stands._form', ['stand' => $stand])
            <div class="actions">
                <button type="submit" class="btn">Enregistrer</button>
                <a href="{{ route('admin.evenements.show', $event) }}" class="btn btn-secondary">Annuler</a>
            </div>
        </form>
    </div>
@endsection
