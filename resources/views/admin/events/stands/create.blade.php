@extends('layouts.app')

@section('title', 'Nouveau stand')

@section('content')
    @include('partials.breadcrumb', ['items' => [
        ['label' => 'Évènements', 'url' => route('admin.evenements.index')],
        ['label' => $event->name, 'url' => route('admin.evenements.show', $event)],
        ['label' => 'Nouveau stand'],
    ]])
    <div class="page-header"><h1>Nouveau stand pour "{{ $event->name }}"</h1></div>

    <div class="card" style="max-width: 640px;">
    @if( env('APP_URL') == 'http://localhost:8000')
        <form method="POST" action="{{ route('admin.evenements.stands.store', $event) }}">
    @else
        <form method="POST" action="{{ 'https' . substr(route('admin.evenements.stands.store', $event),4) }}">
    @endif
            @csrf
            @include('admin.events.stands._form', ['stand' => null])
            <div class="actions">
                <button type="submit" class="btn">Créer</button>
                <a href="{{ route('admin.evenements.show', $event) }}" class="btn btn-secondary">Annuler</a>
            </div>
        </form>
    </div>
@endsection
