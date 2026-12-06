@extends('layouts.app')

@section('title', 'Modifier la section')

@section('content')
    @include('partials.breadcrumb', ['items' => [
        ['label' => 'Domaines & sections', 'url' => route('admin.domaines.index')],
        ['label' => $section->name, 'url' => null],
        ['label' => 'Modifier'],
    ]])
    <div class="page-header"><h1>Modifier "{{ $section->name }}"</h1></div>

    <div class="card" style="max-width: 520px;">

    @if( env('APP_URL') == 'http://localhost:8000')
        <form method="POST" action="{{ route('admin.sections.update', $section) }}">
    @else
        <form method="POST" action="{{ 'https' . substr(route('admin.sections.update', $section),4) }}">
    @endif

            @csrf
            @method('PUT')
            @include('admin.sections._form', ['section' => $section])
            <div class="actions">
                <button type="submit" class="btn">Enregistrer</button>
                <a href="{{ route('admin.domaines.index') }}" class="btn btn-secondary">Annuler</a>
            </div>
        </form>
    </div>
@endsection
