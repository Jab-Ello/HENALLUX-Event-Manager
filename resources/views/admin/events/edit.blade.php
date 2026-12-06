@extends('layouts.app')

@section('title', "Modifier l'évènement")

@section('content')
    @include('partials.breadcrumb', ['items' => [
        ['label' => 'Évènements', 'url' => route('admin.evenements.index')],
        ['label' => $event->name, 'url' => route('admin.evenements.show', $event)],
        ['label' => 'Modifier'],
    ]])
    <div class="page-header"><h1>Modifier "{{ $event->name }}"</h1></div>

    <div style="max-width: 820px;">

    @if( env('APP_URL') == 'http://localhost:8000')
        <form method="POST" action="{{ route('admin.evenements.update', $event) }}">
    @else
        <form method="POST" action="{{ 'https' . substr(route('admin.evenements.update', $event),4) }}">
    @endif

            @csrf
            @method('PUT')
            @include('admin.events._form', ['event' => $event])
            <div class="actions">
                <button type="submit" class="btn">Enregistrer</button>
                <a href="{{ route('admin.evenements.show', $event) }}" class="btn btn-secondary">Annuler</a>
            </div>
        </form>
    </div>
@endsection
