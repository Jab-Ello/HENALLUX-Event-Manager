@php
    $professeur = $professeur ?? null;
@endphp

<div class="form-section-title">Identité</div>

<div class="form-row">
    <div class="field">
        <label for="first_name">Prénom</label>
        <input type="text" id="first_name" name="first_name" value="{{ old('first_name', $professeur?->first_name) }}" required autofocus>
        @error('first_name')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div class="field">
        <label for="last_name">Nom</label>
        <input type="text" id="last_name" name="last_name" value="{{ old('last_name', $professeur?->last_name) }}" required>
        @error('last_name')<p class="error">{{ $message }}</p>@enderror
    </div>
</div>

<div class="field">
    <label for="email">Adresse e-mail</label>
    <input type="email" id="email" name="email" value="{{ old('email', $professeur?->email) }}" required placeholder="prenom.nom@henallux.be">
    <p class="hint">Doit se terminer par @{{ config('henallux.email_domain') }}.</p>
    @error('email')<p class="error">{{ $message }}</p>@enderror
</div>

<div class="form-section-title">Rôle &amp; charge de travail</div>

<div class="field">
    <label for="role">Rôle</label>
    <select id="role" name="role" onchange="henalluxToggleWorkloadFields()">
        @foreach ($roles as $role)
            <option value="{{ $role->value }}" @selected(old('role', $professeur?->role?->value) === $role->value)>{{ $role->label() }}</option>
        @endforeach
    </select>
    @error('role')<p class="error">{{ $message }}</p>@enderror
</div>

<div id="professeur-only-fields">
    <div class="form-row">
        <div class="field">
            <label for="domain_id">Domaine</label>
            <select id="domain_id" name="domain_id" onchange="henalluxFilterSections()">
                <option value="">Choisir</option>
                @foreach ($domains as $domain)
                    <option value="{{ $domain->id }}" @selected((string) old('domain_id', $professeur?->domain_id) === (string) $domain->id)>{{ $domain->name }}</option>
                @endforeach
            </select>
            @error('domain_id')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div class="field">
            <label for="section_id">Section (facultatif)</label>
            <select id="section_id" name="section_id">
                <option value="">Aucune</option>
                @foreach ($sections as $section)
                    <option value="{{ $section->id }}" data-domain="{{ $section->domain_id }}" @selected((string) old('section_id', $professeur?->section_id) === (string) $section->id)>{{ $section->name }}</option>
                @endforeach
            </select>
            @error('section_id')<p class="error">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="field">
        <label for="workload_input_type">Charge de travail - mode de saisie</label>
        <select id="workload_input_type" name="workload_input_type" onchange="henalluxToggleWorkloadFields()">
            <option value="">Choisir</option>
            @foreach (\App\Enums\WorkloadInputType::cases() as $type)
                <option value="{{ $type->value }}" @selected(old('workload_input_type', $professeur?->workload_input_type?->value) === $type->value)>{{ $type->label() }}</option>
            @endforeach
        </select>
        @error('workload_input_type')<p class="error">{{ $message }}</p>@enderror
    </div>

    <div class="form-row">
        <div class="field" id="field-workload_tenths">
            <label for="workload_tenths">Charge en dixièmes (sur 10)</label>
            <input type="number" step="0.5" min="0" max="10" id="workload_tenths" name="workload_tenths" value="{{ old('workload_tenths', $professeur?->workload_tenths) }}">
            <p class="hint">10 = temps plein &rarr; 4 évènements/an. Entre 5 et 10 &rarr; 3 évènements/an. 5 &rarr; 2 évènements/an. Moins de 5 &rarr; 1 évènement tous les 2 ans.</p>
            @error('workload_tenths')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div class="field" id="field-workload_events_override">
            <label for="workload_events_override">Évènements requis par an (saisie directe)</label>
            <input type="number" step="1" min="0" id="workload_events_override" name="workload_events_override" value="{{ old('workload_events_override', $professeur?->workload_events_override) }}">
            @error('workload_events_override')<p class="error">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="field" id="field-workload_cycle_reference_year">
        <label for="workload_cycle_reference_year">Année académique de référence du cycle bisannuel (optionnel)</label>
        <input type="number" id="workload_cycle_reference_year" name="workload_cycle_reference_year" value="{{ old('workload_cycle_reference_year', $professeur?->workload_cycle_reference_year) }}" placeholder="ex: 2025">
        <p class="hint">Uniquement utile pour une charge inférieure à 5/10ème. Détermine sur quelle année du cycle de 2 ans porte l'obligation.</p>
        @error('workload_cycle_reference_year')<p class="error">{{ $message }}</p>@enderror
    </div>
</div>

<script>
    function henalluxToggleWorkloadFields() {
        var role = document.getElementById('role').value;
        var workloadType = document.getElementById('workload_input_type').value;
        var showProf = role === 'professeur';

        document.getElementById('professeur-only-fields').style.display = showProf ? 'block' : 'none';
        document.getElementById('field-workload_tenths').style.display = (showProf && workloadType === 'tenths') ? 'block' : 'none';
        document.getElementById('field-workload_events_override').style.display = (showProf && workloadType === 'events') ? 'block' : 'none';
        document.getElementById('field-workload_cycle_reference_year').style.display = (showProf && workloadType === 'tenths') ? 'block' : 'none';
    }

    /**
     * N'affiche, dans la liste des sections, que celles du domaine choisi (ou
     * toutes si aucun domaine n'est encore choisi). Reinitialise la selection
     * si elle ne correspond plus au domaine.
     */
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

    document.addEventListener('DOMContentLoaded', function () {
        henalluxToggleWorkloadFields();
        henalluxFilterSections();
    });
</script>
