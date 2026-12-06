@php
    $stand = $stand ?? null;
    $checkedDomains = collect(old('domain_ids', $stand ? $stand->domains->pluck('id')->all() : []))->map(fn ($id) => (int) $id)->all();
    $checkedSections = collect(old('section_ids', $stand ? $stand->sections->pluck('id')->all() : []))->map(fn ($id) => (int) $id)->all();
@endphp

<div class="field">
    <label for="name">Nom du stand</label>
    <input type="text" id="name" name="name" value="{{ old('name', $stand?->name) }}" required autofocus placeholder="ex: Stand 1 - Accueil">
    @error('name')<p class="error">{{ $message }}</p>@enderror
</div>

<div class="field">
    <label for="description">Description (facultatif)</label>
    <textarea id="description" name="description">{{ old('description', $stand?->description) }}</textarea>
</div>

<div class="form-row">
    <div class="field">
        <label for="min_profs">Nombre de professeurs minimum (facultatif)</label>
        <input type="number" min="0" id="min_profs" name="min_profs" value="{{ old('min_profs', $stand?->min_profs) }}">
        @error('min_profs')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div class="field">
        <label for="max_profs">Nombre de professeurs maximum (facultatif)</label>
        <input type="number" min="0" id="max_profs" name="max_profs" value="{{ old('max_profs', $stand?->max_profs) }}">
        @error('max_profs')<p class="error">{{ $message }}</p>@enderror
    </div>
</div>

<div class="form-row">
    <div class="field">
        <label for="opens_at">Ouvert à partir de (facultatif)</label>
        <input type="datetime-local" id="opens_at" name="opens_at" value="{{ old('opens_at', optional($stand?->opens_at)->format('Y-m-d\TH:i')) }}">
        @error('opens_at')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div class="field">
        <label for="closes_at">Fermé à partir de (facultatif)</label>
        <input type="datetime-local" id="closes_at" name="closes_at" value="{{ old('closes_at', optional($stand?->closes_at)->format('Y-m-d\TH:i')) }}">
        @error('closes_at')<p class="error">{{ $message }}</p>@enderror
    </div>
</div>

<div class="form-section-title">Qui peut s'inscrire ?</div>

<div class="field checkbox-field">
    <input type="checkbox" id="open_to_all" name="open_to_all" value="1" @checked(old('open_to_all', $stand?->open_to_all ?? false)) onchange="henalluxToggleStandTags()">
    <label for="open_to_all" style="margin: 0; font-weight: 400;">Accès ouvert à tous les professeurs</label>
</div>

<div id="stand-tags-fields">
    <p class="hint">Sinon, réservez ce stand aux professeurs d'un ou plusieurs domaines et/ou sections (l'un ou l'autre suffit pour être éligible).</p>

    <div class="field" id="stand-domains-field">
        <label>Domaines autorisés</label>
        @if ($domains->isEmpty())
            <div class="checklist"><p class="checklist-empty">Aucun domaine.</p></div>
        @else
            <div class="checklist">
                @foreach ($domains as $domain)
                    <label class="checklist__item">
                        <input type="checkbox" name="domain_ids[]" value="{{ $domain->id }}" @checked(in_array($domain->id, $checkedDomains, true))>
                        <span>{{ $domain->name }}</span>
                    </label>
                @endforeach
            </div>
        @endif
    </div>

    <div class="field">
        <label>Sections autorisées</label>
        <p class="hint" id="stand-sections-no-domain" style="margin-top:0;">Choisissez d'abord un ou plusieurs domaines ci-dessus pour pouvoir autoriser des sections.</p>
        @if ($sections->isEmpty())
            <div class="checklist" id="stand-sections-field" hidden><p class="checklist-empty">Aucune section.</p></div>
        @else
            <div class="checklist" id="stand-sections-field" hidden>
                @foreach ($sections as $section)
                    <label class="checklist__item" data-domain="{{ $section->domain_id }}">
                        <input type="checkbox" name="section_ids[]" value="{{ $section->id }}" @checked(in_array($section->id, $checkedSections, true))>
                        <span>{{ $section->name }}</span>
                    </label>
                @endforeach
            </div>
        @endif
    </div>
</div>

<script>
    function henalluxToggleStandTags() {
        var openToAll = document.getElementById('open_to_all').checked;
        document.getElementById('stand-tags-fields').style.display = openToAll ? 'none' : 'block';
    }

    function henalluxFilterStandSections() {
        var domainsField = document.getElementById('stand-domains-field');
        var sectionsField = document.getElementById('stand-sections-field');
        var noDomainHint = document.getElementById('stand-sections-no-domain');
        if (! domainsField || ! sectionsField) {
            return;
        }

        var checkedDomains = Array.prototype.map.call(
            domainsField.querySelectorAll('input[type="checkbox"]:checked'),
            function (checkbox) { return checkbox.value; }
        );
        var anySectionChecked = sectionsField.querySelector('input[type="checkbox"]:checked') !== null;

        if (checkedDomains.length === 0 && ! anySectionChecked) {
            sectionsField.hidden = true;
            if (noDomainHint) { noDomainHint.style.display = 'block'; }
            return;
        }

        sectionsField.hidden = false;
        if (noDomainHint) { noDomainHint.style.display = 'none'; }

        // On ne decoche jamais une section automatiquement (pour ne pas perdre
        // une valeur deja enregistree) : on se contente de masquer les sections
        // dont le domaine n'est pas coche, sauf si elles sont deja cochees.
        sectionsField.querySelectorAll('.checklist__item').forEach(function (item) {
            var checkbox = item.querySelector('input[type="checkbox"]');
            var matchesDomain = checkedDomains.indexOf(item.dataset.domain) !== -1;
            var isChecked = checkbox && checkbox.checked;
            item.style.display = (matchesDomain || isChecked) ? 'flex' : 'none';
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        henalluxToggleStandTags();
        var domainsField = document.getElementById('stand-domains-field');
        if (domainsField) {
            domainsField.addEventListener('change', henalluxFilterStandSections);
        }
        henalluxFilterStandSections();
    });
</script>
