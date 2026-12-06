@extends('layouts.guest')

@section('title', 'Finaliser votre inscription')
@section('subtitle', 'Plus qu\'une étape : complétez votre profil')

@section('content')
    <div class="alert alert-info" style="margin-bottom: 1.25rem;">
        @include('partials.icon', ['name' => 'check-circle'])
        <span>Connecté avec le compte de l'école en tant que <strong>{{ $identity['first_name'] }} {{ $identity['last_name'] }}</strong> ({{ $identity['email'] }}).</span>
    </div>

@if( env('APP_URL') == 'http://localhost:8000')
    <form method="POST" action="{{ route('sso.complete-profile.store') }}">
@else
    <form method="POST" action="{{ 'https' . substr(route('sso.complete-profile.store'),4) }}">
@endif

        @csrf

        <div class="field">
            <label for="domain_id">Domaine</label>
            <select id="domain_id" name="domain_id" required autofocus onchange="henalluxFilterSections()">
                <option value="">Choisir</option>
                @foreach ($domains as $domain)
                    <option value="{{ $domain->id }}" @selected((string) old('domain_id') === (string) $domain->id)>{{ $domain->name }}</option>
                @endforeach
            </select>
            @if ($domains->isEmpty())
                <p class="hint">Aucun domaine n'est encore configuré : contactez un administrateur.</p>
            @endif
            @error('domain_id')<p class="error">{{ $message }}</p>@enderror
        </div>

        @if ($sections->isNotEmpty())
            <div class="field">
                <label for="section_id">Section (facultatif)</label>
                <select id="section_id" name="section_id">
                    <option value="">Aucune</option>
                    @foreach ($sections as $section)
                        <option value="{{ $section->id }}" data-domain="{{ $section->domain_id }}" @selected((string) old('section_id') === (string) $section->id)>{{ $section->name }}</option>
                    @endforeach
                </select>
            </div>
        @endif

        <div class="field">
            <label for="workload_tenths">Charge en dixièmes (sur 10)</label>
            <input type="number" step="0.5" min="0" max="10" id="workload_tenths" name="workload_tenths" value="{{ old('workload_tenths') }}" required>
            <p class="hint">Détermine automatiquement le nombre d'évènements à rejoindre chaque année : 10 = temps plein &rarr; 4 évènements/an. Entre 5 et 10 &rarr; 3 évènements/an. 5 &rarr; 2 évènements/an. Moins de 5 &rarr; 1 évènement tous les 2 ans.</p>
            @error('workload_tenths')<p class="error">{{ $message }}</p>@enderror
        </div>

        <button type="submit" class="btn btn-block">Créer mon compte</button>
    </form>

    <script>
        function henalluxFilterSections() {
            var domainId = document.getElementById('domain_id').value;
            var select = document.getElementById('section_id');
            if (! select) {
                return;
            }

            Array.prototype.forEach.call(select.options, function (option) {
                if (! option.value) {
                    return;
                }
                var matches = ! domainId || option.dataset.domain === domainId;
                option.hidden = ! matches;
                if (! matches && option.selected) {
                    select.value = '';
                }
            });
        }
        document.addEventListener('DOMContentLoaded', henalluxFilterSections);
    </script>
@endsection
