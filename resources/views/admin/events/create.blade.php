@extends('layouts.app')

@section('title', 'Nouvel évènement')

@section('content')
    @include('partials.breadcrumb', ['items' => [
        ['label' => 'Évènements', 'url' => route('admin.evenements.index')],
        ['label' => 'Nouvel évènement'],
    ]])
    <div class="page-header"><h1>Nouvel évènement</h1></div>

    <div style="max-width: 820px;">

    @if( env('APP_URL') == 'http://localhost:8000')
        <form method="POST" action="{{ route('admin.evenements.store') }}">
    @else
        <form method="POST" action="{{ 'https' . substr(route('admin.evenements.store'),4)}}">
    @endif

            @csrf
            @include('admin.events._form', ['event' => null])
            <div class="actions">
                <button type="submit" class="btn">Créer l'évènement</button>
                <a href="{{ route('admin.evenements.index') }}" class="btn btn-secondary">Annuler</a>
            </div>
        </form>
    </div>
@endsection
