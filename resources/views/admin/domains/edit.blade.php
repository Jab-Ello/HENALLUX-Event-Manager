@extends('layouts.app')

@section('title', 'Modifier le domaine')

@section('content')
    @include('partials.breadcrumb', ['items' => [
        ['label' => 'Domaines & sections', 'url' => route('admin.domaines.index')],
        ['label' => $domain->name],
    ]])
    <div class="page-header"><h1>Modifier le domaine</h1></div>

    <div class="card" style="max-width: 560px;">

    @if( env('APP_URL') == 'http://localhost:8000')
        <form method="POST" action="{{ route('admin.domaines.update', $domain) }}">
    @else
        <form method="POST" action="{{'https' . substr(route('admin.domaines.update', $domain),4)}}">
    @endif

            @csrf
            @method('PUT')
            <div class="field">
                <label for="name">Nom du domaine</label>
                <input type="text" id="name" name="name" value="{{ old('name', $domain->name) }}" required autofocus>
                @error('name')<p class="error">{{ $message }}</p>@enderror
            </div>

            @include('admin.domains._professeurs_checklist', ['professeurs' => $professeurs, 'assignedIds' => $assignedIds])

            <div class="actions">
                <button type="submit" class="btn">Enregistrer</button>
                <a href="{{ route('admin.domaines.index') }}" class="btn btn-secondary">Annuler</a>
            </div>
        </form>
    </div>
@endsection
