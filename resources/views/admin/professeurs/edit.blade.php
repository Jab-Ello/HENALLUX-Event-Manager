@extends('layouts.app')

@section('title', 'Modifier le compte')

@section('content')
    @include('partials.breadcrumb', ['items' => [
        ['label' => 'Professeurs', 'url' => route('admin.professeurs.index')],
        ['label' => $professeur->full_name, 'url' => route('admin.professeurs.show', $professeur)],
        ['label' => 'Modifier'],
    ]])
    <div class="page-header"><h1>Modifier le compte de {{ $professeur->full_name }}</h1></div>

    <div class="card" style="max-width: 640px;">

    @if( env('APP_URL') == 'http://localhost:8000')
        <form method="POST" action="{{ route('admin.professeurs.update', $professeur) }}">
    @else
        <form method="POST" action="{{ 'https' . substr(route('admin.professeurs.update',$professeur),4) }}">
    @endif

            @csrf
            @method('PUT')
            @include('admin.professeurs._form', ['professeur' => $professeur])
            <div class="actions">
                <button type="submit" class="btn">Enregistrer</button>
                <a href="{{ route('admin.professeurs.index') }}" class="btn btn-secondary">Annuler</a>
            </div>
        </form>
    </div>
@endsection
