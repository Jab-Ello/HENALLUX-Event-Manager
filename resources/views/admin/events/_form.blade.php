@php
    $event = $event ?? null;
    $checkedDomains = collect(old('domain_ids', $event ? $event->domains->pluck('id')->all() : []))->map(fn ($id) => (int) $id)->all();
    $checkedSections = collect(old('section_ids', $event ? $event->sections->pluck('id')->all() : []))->map(fn ($id) => (int) $id)->all();
    $timeSlots = old('time_slots', $event
        ? $event->timeSlots->map(fn ($slot) => [
            'id' => $slot->id,
            'label' => $slot->label,
            'starts_at' => optional($slot->starts_at)->format('H:i'),
            'ends_at' => optional($slot->ends_at)->format('H:i'),
        ])->all()
        : []);
    $stands = old('stands', $event
        ? $event->stands->map(fn ($stand) => [
            'id' => $stand->id,
            'name' => $stand->name,
            'description' => $stand->description,
            'min_profs' => $stand->min_profs,
            'max_profs' => $stand->max_profs,
            'opens_at' => optional($stand->opens_at)->format('Y-m-d\TH:i'),
            'closes_at' => optional($stand->closes_at)->format('Y-m-d\TH:i'),
        ])->all()
        : []);
@endphp

<div class="card">
    <div class="card__header"><h2>Informations générales</h2></div>

    <div class="field">
        <label for="name">Nom de l'évènement</label>
        <input type="text" id="name" name="name" value="{{ old('name', $event?->name) }}" required autofocus placeholder="ex: Journée portes ouvertes">
        @error('name')<p class="error">{{ $message }}</p>@enderror
    </div>

    <div class="field">
        <label for="address">Adresse</label>
        <input type="text" id="address" name="address" value="{{ old('address', $event?->address) }}" required>
        @error('address')<p class="error">{{ $message }}</p>@enderror
    </div>

    <div class="form-row">
        <div class="field">
            <label for="description">Description (facultatif)</label>
            <textarea id="description" name="description">{{ old('description', $event?->description) }}</textarea>
        </div>
        <div class="field">
            <label for="practical_info">Infos pratiques (facultatif)</label>
            <textarea id="practical_info" name="practical_info" placeholder="Parking, matériel à apporter, tenue, ...">{{ old('practical_info', $event?->practical_info) }}</textarea>
        </div>
    </div>
</div>

<div class="card">
    <div class="card__header"><h2>Planification</h2></div>

    <div class="form-row">
        <div class="field">
            <label for="event_date">Date et heure de l'évènement</label>
            <input type="datetime-local" id="event_date" name="event_date" value="{{ old('event_date', optional($event?->event_date)->format('Y-m-d\TH:i')) }}" required>
            @error('event_date')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div class="field">
            <label for="registration_deadline">Date limite d'inscription (facultatif)</label>
            <input type="datetime-local" id="registration_deadline" name="registration_deadline" value="{{ old('registration_deadline', optional($event?->registration_deadline)->format('Y-m-d\TH:i')) }}">
            <p class="hint">Visible des professeurs. Laisser vide pour ne pas en fixer.</p>
            <p class="hint" id="registration-deadline-hint" style="color: var(--danger); display:none;">La date limite d'inscription doit être avant (ou égale à) la date de l'évènement.</p>
            @error('registration_deadline')<p class="error">{{ $message }}</p>@enderror
        </div>
    </div>

    <div class="form-row">
        <div class="field checkbox-field" style="align-self:center;">
            <input type="checkbox" id="registration_open" name="registration_open" value="1" @checked(old('registration_open', $event?->registration_open ?? true))>
            <label for="registration_open" style="margin: 0; font-weight: 400;">Inscriptions ouvertes dès la création</label>
        </div>
        <div class="field">
            <label for="max_registrations">Nombre d'inscriptions maximum (facultatif)</label>
            <input type="number" step="1" min="1" id="max_registrations" name="max_registrations" value="{{ old('max_registrations', $event?->max_registrations) }}">
            <p class="hint">Laisser vide pour un nombre illimité. Un tag "Complet" apparaît automatiquement une fois ce nombre atteint, et le nombre maximum de professeurs par stand ne pourra jamais le dépasser.</p>
            @error('max_registrations')<p class="error">{{ $message }}</p>@enderror
        </div>
    </div>
</div>

<div class="card">
    <div class="card__header"><h2>Public cible</h2></div>
    <p class="hint" style="margin-top: -0.1rem;">Cochez un ou plusieurs domaines et/ou sections pour restreindre l'évènement aux professeurs correspondants (l'un ou l'autre suffit). Ne rien cocher = évènement ouvert à tous les professeurs.</p>

    <div class="grid-2">
        <div class="field" id="event-domains-field">
            <label>Domaines</label>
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
            <label>Sections</label>
            <p class="hint" id="event-sections-no-domain" style="margin-top:0;">Choisissez d'abord un ou plusieurs domaines ci-contre pour pouvoir cibler des sections.</p>
            @if ($sections->isEmpty())
                <div class="checklist" id="event-sections-field" hidden><p class="checklist-empty">Aucune section.</p></div>
            @else
                <div class="checklist" id="event-sections-field" hidden>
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
</div>

<div class="card">
    <div class="card__header">
        <h2>Tranches horaires <span class="hint" style="font-weight:400;">(facultatif)</span></h2>
    </div>
    <p class="hint" style="margin-top: -0.1rem;">Si l'évènement propose plusieurs créneaux (ex : 10h-14h ou 16h-18h), ajoutez-les ici. Il suffit d'indiquer l'heure : la date de l'évènement ci-dessus s'applique automatiquement. Un professeur qui s'inscrit choisira alors un ou plusieurs créneaux (ou toute la journée) : chaque créneau choisi compte pour 1 évènement dans sa charge. Sans créneau, l'évènement compte pour 1.</p>

    <div id="time-slots-list">
        @foreach ($timeSlots as $i => $slot)
            <div class="time-slot-row" data-slot-row>
                <div class="time-slot-row__fields">
                    <input type="hidden" name="time_slots[{{ $i }}][id]" value="{{ $slot['id'] ?? '' }}">
                    <span class="time-slot-row__index">{{ $i + 1 }}</span>
                    <div class="field">
                        <label>Libellé (facultatif)</label>
                        <input type="text" name="time_slots[{{ $i }}][label]" value="{{ $slot['label'] ?? '' }}" placeholder="ex: Matinée">
                    </div>
                    <div class="field">
                        <label>Début</label>
                        <input type="time" name="time_slots[{{ $i }}][starts_at]" value="{{ $slot['starts_at'] ?? '' }}">
                    </div>
                    <div class="field">
                        <label>Fin</label>
                        <input type="time" name="time_slots[{{ $i }}][ends_at]" value="{{ $slot['ends_at'] ?? '' }}">
                    </div>
                    <button type="button" class="btn btn-danger btn-sm time-slot-row__remove" aria-label="Retirer ce créneau">
                        @include('partials.icon', ['name' => 'x'])
                    </button>
                </div>
            </div>
        @endforeach
    </div>

    <button type="button" class="btn btn-secondary btn-sm" id="add-time-slot">@include('partials.icon', ['name' => 'plus']) Ajouter un créneau</button>
    @error('time_slots')<p class="error">{{ $message }}</p>@enderror
</div>

<div class="card">
    <div class="card__header">
        <h2>Stands <span class="hint" style="font-weight:400;">(facultatif)</span></h2>
    </div>
    <p class="hint" style="margin-top: -0.1rem;">
        Ajoutez ici les stands que les professeurs pourront choisir en s'inscrivant. Un stand ajouté ici est
        ouvert à tous les professeurs par défaut ; pour le restreindre à des domaines/sections précis, utilisez
        "Modifier" sur sa fiche une fois l'évènement enregistré.
    </p>

    <div id="stands-list">
        @foreach ($stands as $i => $stand)
            <div class="stand-row" data-stand-row>
                <div class="stand-row__header">
                    <span class="time-slot-row__index">{{ $i + 1 }}</span>
                    <input type="hidden" name="stands[{{ $i }}][id]" value="{{ $stand['id'] ?? '' }}">
                    <div class="field" style="flex:1; margin-bottom:0;">
                        <label>Nom du stand</label>
                        <input type="text" name="stands[{{ $i }}][name]" value="{{ $stand['name'] ?? '' }}" placeholder="ex: Stand robotique">
                        @error("stands.$i.name")<p class="error">{{ $message }}</p>@enderror
                    </div>
                    <button type="button" class="btn btn-danger btn-sm stand-row__remove" aria-label="Retirer ce stand">
                        @include('partials.icon', ['name' => 'x'])
                    </button>
                </div>
                <div class="field">
                    <label>Description (facultatif)</label>
                    <textarea name="stands[{{ $i }}][description]" rows="2">{{ $stand['description'] ?? '' }}</textarea>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label>Professeurs minimum (facultatif)</label>
                        <input type="number" min="0" name="stands[{{ $i }}][min_profs]" value="{{ $stand['min_profs'] ?? '' }}">
                    </div>
                    <div class="field">
                        <label>Professeurs maximum (facultatif)</label>
                        <input type="number" min="0" name="stands[{{ $i }}][max_profs]" value="{{ $stand['max_profs'] ?? '' }}">
                        @error("stands.$i.max_profs")<p class="error">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label>Ouvert à partir de (facultatif)</label>
                        <input type="datetime-local" name="stands[{{ $i }}][opens_at]" value="{{ $stand['opens_at'] ?? '' }}">
                    </div>
                    <div class="field">
                        <label>Fermé à partir de (facultatif)</label>
                        <input type="datetime-local" name="stands[{{ $i }}][closes_at]" value="{{ $stand['closes_at'] ?? '' }}">
                        @error("stands.$i.closes_at")<p class="error">{{ $message }}</p>@enderror
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <button type="button" class="btn btn-secondary btn-sm" id="add-stand">@include('partials.icon', ['name' => 'plus']) Ajouter un stand</button>
</div>

<style>
    .time-slot-row {
        padding: 0.85rem 0.9rem;
        border: 1px solid var(--border, #e4e4e7);
        border-radius: 0.6rem;
        margin-bottom: 0.75rem;
    }
    .time-slot-row__fields {
        display: flex;
        align-items: flex-end;
        gap: 0.75rem;
    }
    .time-slot-row .field { margin-bottom: 0; flex: 1; }
    .time-slot-row__index {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 1.6rem;
        height: 1.6rem;
        border-radius: 50%;
        background: var(--surface-muted, #f4f4f5);
        font-size: 0.78rem;
        font-weight: 600;
        flex: 0 0 auto;
        margin-bottom: 0.6rem;
    }
    .time-slot-row__remove { flex: 0 0 auto; }

    .stand-row {
        padding: 0.9rem 1rem;
        border: 1px solid var(--border, #e4e4e7);
        border-radius: 0.6rem;
        margin-bottom: 0.9rem;
    }
    .stand-row__header {
        display: flex;
        align-items: flex-end;
        gap: 0.75rem;
        margin-bottom: 0.75rem;
    }
    .stand-row__remove { flex: 0 0 auto; }
</style>

<script>
    function henalluxFilterEventSections() {
        var domainsField = document.getElementById('event-domains-field');
        var sectionsField = document.getElementById('event-sections-field');
        var noDomainHint = document.getElementById('event-sections-no-domain');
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

    // ---------- Coherence des dates (confort visuel avant l'envoi -- la
    // vraie contrainte reste cote serveur, voir StoreEventRequest/
    // UpdateEventRequest : "registration_deadline" avant ou egal a
    // "event_date") ----------
    function henalluxUpdateDeadlineHint() {
        var eventDateInput = document.getElementById('event_date');
        var deadlineInput = document.getElementById('registration_deadline');
        var hint = document.getElementById('registration-deadline-hint');
        if (! eventDateInput || ! deadlineInput || ! hint) { return; }

        if (! eventDateInput.value || ! deadlineInput.value) {
            hint.style.display = 'none';
            return;
        }

        hint.style.display = deadlineInput.value > eventDateInput.value ? 'block' : 'none';
    }

    // ---------- Tranches horaires ----------
    (function () {
        var list = document.getElementById('time-slots-list');
        var addButton = document.getElementById('add-time-slot');
        var index = {{ count($timeSlots) }};

        function renumber() {
            list.querySelectorAll('[data-slot-row]').forEach(function (row, i) {
                var badge = row.querySelector('.time-slot-row__index');
                if (badge) {
                    badge.textContent = i + 1;
                }
            });
        }

        function attachRemove(row) {
            row.querySelector('.time-slot-row__remove').addEventListener('click', function () {
                row.remove();
                renumber();
            });
        }

        addButton.addEventListener('click', function () {
            var row = document.createElement('div');
            row.className = 'time-slot-row';
            row.setAttribute('data-slot-row', '');
            row.innerHTML =
                '<div class="time-slot-row__fields">' +
                '<input type="hidden" name="time_slots[' + index + '][id]" value="">' +
                '<span class="time-slot-row__index"></span>' +
                '<div class="field"><label>Libellé (facultatif)</label>' +
                '<input type="text" name="time_slots[' + index + '][label]" placeholder="ex: Matinée"></div>' +
                '<div class="field"><label>Début</label>' +
                '<input type="time" name="time_slots[' + index + '][starts_at]"></div>' +
                '<div class="field"><label>Fin</label>' +
                '<input type="time" name="time_slots[' + index + '][ends_at]"></div>' +
                '<button type="button" class="btn btn-danger btn-sm time-slot-row__remove" aria-label="Retirer ce créneau">' +
                '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><line x1="6" y1="6" x2="18" y2="18"/><line x1="18" y1="6" x2="6" y2="18"/></svg>' +
                '</button>' +
                '</div>';
            list.appendChild(row);
            attachRemove(row);
            index++;
            renumber();
        });

        list.querySelectorAll('[data-slot-row]').forEach(attachRemove);
    })();

    // ---------- Stands ----------
    (function () {
        var list = document.getElementById('stands-list');
        var addButton = document.getElementById('add-stand');
        var index = {{ count($stands) }};

        function renumber() {
            list.querySelectorAll('[data-stand-row]').forEach(function (row, i) {
                var badge = row.querySelector('.time-slot-row__index');
                if (badge) {
                    badge.textContent = i + 1;
                }
            });
        }

        function attachRemove(row) {
            row.querySelector('.stand-row__remove').addEventListener('click', function () {
                row.remove();
                renumber();
            });
        }

        addButton.addEventListener('click', function () {
            var row = document.createElement('div');
            row.className = 'stand-row';
            row.setAttribute('data-stand-row', '');
            row.innerHTML =
                '<div class="stand-row__header">' +
                '<span class="time-slot-row__index"></span>' +
                '<input type="hidden" name="stands[' + index + '][id]" value="">' +
                '<div class="field" style="flex:1; margin-bottom:0;"><label>Nom du stand</label>' +
                '<input type="text" name="stands[' + index + '][name]" placeholder="ex: Stand robotique"></div>' +
                '<button type="button" class="btn btn-danger btn-sm stand-row__remove" aria-label="Retirer ce stand">' +
                '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><line x1="6" y1="6" x2="18" y2="18"/><line x1="18" y1="6" x2="6" y2="18"/></svg>' +
                '</button>' +
                '</div>' +
                '<div class="field"><label>Description (facultatif)</label>' +
                '<textarea name="stands[' + index + '][description]" rows="2"></textarea></div>' +
                '<div class="form-row">' +
                '<div class="field"><label>Professeurs minimum (facultatif)</label>' +
                '<input type="number" min="0" name="stands[' + index + '][min_profs]"></div>' +
                '<div class="field"><label>Professeurs maximum (facultatif)</label>' +
                '<input type="number" min="0" name="stands[' + index + '][max_profs]"></div>' +
                '</div>' +
                '<div class="form-row">' +
                '<div class="field"><label>Ouvert à partir de (facultatif)</label>' +
                '<input type="datetime-local" name="stands[' + index + '][opens_at]"></div>' +
                '<div class="field"><label>Fermé à partir de (facultatif)</label>' +
                '<input type="datetime-local" name="stands[' + index + '][closes_at]"></div>' +
                '</div>';
            list.appendChild(row);
            attachRemove(row);
            index++;
            renumber();
        });

        list.querySelectorAll('[data-stand-row]').forEach(attachRemove);
    })();

    document.addEventListener('DOMContentLoaded', function () {
        var domainsField = document.getElementById('event-domains-field');
        if (domainsField) {
            domainsField.addEventListener('change', henalluxFilterEventSections);
        }
        henalluxFilterEventSections();

        var eventDateInput = document.getElementById('event_date');
        var deadlineInput = document.getElementById('registration_deadline');
        if (eventDateInput) { eventDateInput.addEventListener('input', henalluxUpdateDeadlineHint); }
        if (deadlineInput) { deadlineInput.addEventListener('input', henalluxUpdateDeadlineHint); }
        henalluxUpdateDeadlineHint();
    });
</script>
