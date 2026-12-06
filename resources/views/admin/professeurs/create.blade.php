@extends('layouts.app')

@section('title', 'Nouveau compte')

@section('content')
    @include('partials.breadcrumb', ['items' => [
        ['label' => 'Professeurs', 'url' => route('admin.professeurs.index')],
        ['label' => 'Nouveau compte'],
    ]])
    <div class="page-header"><h1>Nouveau compte</h1></div>

    <div class="card" style="max-width: 640px;">

    @if( env('APP_URL') == 'http://localhost:8000')
        <form method="POST" action="{{ route('admin.professeurs.store') }}">
    @else
        <form method="POST" action="{{ 'https' . substr(route('admin.professeurs.store', $domain),4) }}">
    @endif

            @csrf
            @include('admin.professeurs._form', ['professeur' => null])
            <div class="actions">
                <button type="submit" class="btn">Créer le compte</button>
                <a href="{{ route('admin.professeurs.index') }}" class="btn btn-secondary">Annuler</a>
            </div>
        </form>
    </div>
@endsection
