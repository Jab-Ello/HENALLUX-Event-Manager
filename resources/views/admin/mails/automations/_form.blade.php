@php
    $automation = $automation ?? null;
    $currentAction = $automation?->actions->first();
@endphp

<div class="field">
    <label for="name">Nom de la règle</label>
    <input type="text" id="name" name="name" value="{{ old('name', $automation?->name) }}" required autofocus placeholder="Ex : Rappel 3h avant l'évènement">
    @error('name')<p class="error">{{ $message }}</p>@enderror
</div>

<div class="rule-step">
    <span class="rule-step__label">Quand ?</span>
    <h3 class="rule-step__title">Déclencheur</h3>

    <div class="field">
        <label for="trigger_key">Ce qui déclenche la règle</label>
        <select id="trigger_key" name="trigger_key" required onchange="henalluxOnTriggerChange()">
            <option value="">Choisir</option>
            @foreach ($triggerOptions as $trigger)
                <option value="{{ $trigger['value'] }}" @selected(old('trigger_key', $automation?->trigger_key?->value) === $trigger['value'])>{{ $trigger['label'] }}</option>
            @endforeach
        </select>
        @error('trigger_key')<p class="error">{{ $message }}</p>@enderror
    </div>

    <div id="trigger-delay-fields" class="form-row" hidden>
        <div class="field">
            <label for="delay_value">Délai</label>
            <input type="number" id="delay_value" name="delay_value" min="0" max="365" value="{{ old('delay_value', $automation?->delayValue() ?? 0) }}">
            <p class="hint" id="delay_value_hint"></p>
            @error('delay_value')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div class="field" id="delay_unit_field">
            <label for="delay_unit">Unité</label>
            <select id="delay_unit" name="delay_unit">
                @foreach (\App\Enums\ReminderDelayUnit::cases() as $unit)
                    <option value="{{ $unit->value }}" @selected(old('delay_unit', $automation?->delayUnit()) === $unit->value)>{{ $unit->label() }}</option>
                @endforeach
            </select>
            @error('delay_unit')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div class="field" id="direction_field">
            <label for="direction">Par rapport à la date</label>
            <select id="direction" name="direction">
                <option value="before" @selected(old('direction', $automation?->delayDirection() ?? 'before') === 'before')>Avant l'évènement</option>
                <option value="after" @selected(old('direction', $automation?->delayDirection()) === 'after')>Après l'évènement</option>
            </select>
        </div>
    </div>
</div>

<div class="rule-step">
    <span class="rule-step__label">Si ? (facultatif)</span>
    <h3 class="rule-step__title">Conditions</h3>

    <div id="condition-groups"></div>
    <button type="button" class="text-link-btn" onclick="henalluxAddConditionGroup()">@include('partials.icon', ['name' => 'plus']) Ajouter un groupe de conditions (ET)</button>
    <p class="hint" style="margin: 0.35rem 0 0;">Un nouveau groupe s'ajoute aux autres avec "ET" ; utilisez "+ Alternative (OU)" dans un groupe pour dire "l'une OU l'autre de ces conditions".</p>
    <input type="hidden" name="conditions_json" id="conditions_json">
    @error('conditions')<p class="error">{{ $message }}</p>@enderror
</div>

<div class="rule-step">
    <span class="rule-step__label">Pour qui ?</span>
    <h3 class="rule-step__title">Audience</h3>

    <div class="field">
        <label for="audience_type">Qui reçoit ce mail</label>
        <select id="audience_type" name="audience_type" required onchange="henalluxOnAudienceChange()">
            <option value="" disabled hidden @selected(! old('audience_type', $automation?->audience_type?->value))>Choisir</option>
            @foreach ($audienceOptions as $audience)
                <option value="{{ $audience['value'] }}" @selected(old('audience_type', $automation?->audience_type?->value) === $audience['value'])>{{ $audience['label'] }}</option>
            @endforeach
        </select>
        @error('audience_type')<p class="error">{{ $message }}</p>@enderror
    </div>

    @php
        $checkedAudienceDomains = collect(old('domain_ids', $automation?->audience_config['domain_ids'] ?? []))->map(fn ($id) => (int) $id)->all();
        $checkedAudienceSections = collect(old('section_ids', $automation?->audience_config['section_ids'] ?? []))->map(fn ($id) => (int) $id)->all();
    @endphp
    <div id="audience-group-fields" hidden>
        <div class="grid-2">
            <div class="field" id="audience-domains-field">
                <label>Domaines</label>
                <div class="checklist">
                    @foreach ($domains as $domain)
                        <label class="checklist__item">
                            <input type="checkbox" name="domain_ids[]" value="{{ $domain->id }}" @checked(in_array($domain->id, $checkedAudienceDomains, true)) onchange="henalluxFilterAudienceSections()">
                            <span>{{ $domain->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
            <div class="field">
                <label>Sections</label>
                <p class="hint" id="audience-sections-no-domain" style="margin-top:0;">Choisissez d'abord un ou plusieurs domaines ci-contre pour pouvoir cibler des sections.</p>
                <div class="checklist" id="audience-sections-field" hidden>
                    @foreach ($sections as $section)
                        <label class="checklist__item" data-domain="{{ $section->domain_id }}">
                            <input type="checkbox" name="section_ids[]" value="{{ $section->id }}" @checked(in_array($section->id, $checkedAudienceSections, true))>
                            <span>{{ $section->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>
        @error('domain_ids')<p class="error">{{ $message }}</p>@enderror
    </div>

    <div id="audience-specific-fields" hidden>
        @php $selectedUserIds = collect(old('user_ids', $automation?->audience_config['user_ids'] ?? []))->map(fn ($id) => (int) $id)->all(); @endphp
        <div class="field">
            <label>Professeurs concernés</label>
            <div class="checklist">
                @foreach ($professeurs as $professeur)
                    <label class="checklist__item">
                        <input type="checkbox" name="user_ids[]" value="{{ $professeur->id }}" @checked(in_array($professeur->id, $selectedUserIds, true))>
                        <span>{{ $professeur->full_name }}</span>
                        <span class="cell-muted" style="margin-left:auto;">{{ $professeur->domain?->name ?? 'Sans domaine' }}</span>
                    </label>
                @endforeach
            </div>
            @error('user_ids')<p class="error">{{ $message }}</p>@enderror
        </div>
    </div>

    <div id="audience-addresses-fields" hidden>
        <div class="field">
            <label for="addresses">Adresses e-mail (une par ligne)</label>
            <textarea id="addresses" name="addresses" rows="4" placeholder="jean.dupont@henallux.be&#10;Marie Martin &lt;marie.martin@henallux.be&gt;">{{ old('addresses', $automation?->audience_config['addresses'] ?? '') }}</textarea>
            @error('addresses')<p class="error">{{ $message }}</p>@enderror
        </div>
    </div>
</div>

<div class="rule-step">
    <span class="rule-step__label">Alors</span>
    <h3 class="rule-step__title">Action</h3>

    <div class="field">
        <label for="email_template_id">Envoyer le template</label>
        <select id="email_template_id" name="email_template_id" required onchange="henalluxOnTemplateChange()">
            <option value="" disabled hidden @selected(! old('email_template_id', $currentAction?->email_template_id))>Choisir un template</option>
            @foreach ($emailTemplates as $emailTemplate)
                <option value="{{ $emailTemplate->id }}" data-preview-url="{{ route('admin.mails.templates.preview', $emailTemplate) }}" @selected((int) old('email_template_id', $currentAction?->email_template_id) === $emailTemplate->id)>{{ $emailTemplate->name }}</option>
            @endforeach
        </select>
        @error('email_template_id')<p class="error">{{ $message }}</p>@enderror
        @if ($emailTemplates->isEmpty())
            <p class="hint">Aucun template de contenu pour le moment. <a href="{{ route('admin.mails.templates.create') }}">Créez-en un d'abord</a>.</p>
        @endif
    </div>

    <div class="email-preview" id="action-preview" hidden>
        <div class="email-preview__subject" id="action-preview-subject"></div>
        <div class="email-preview__body" id="action-preview-body"></div>
    </div>
</div>

<div class="field checkbox-field" style="margin-top: 1.5rem;">
    {{-- Champ cache avant la case a cocher : une case decochee ne soumet
    aucune valeur en HTML, donc sans cela "enabled" resterait toujours vrai
    apres desactivation depuis ce formulaire. --}}
    <input type="hidden" name="enabled" value="0">
    <input type="checkbox" id="enabled" name="enabled" value="1" @checked(old('enabled', $automation?->enabled ?? true))>
    <label for="enabled" style="margin:0;">Règle active</label>
</div>

<script>
    var HENALLUX_TRIGGERS = @json(collect($triggerOptions)->keyBy('value'));
    var HENALLUX_AUDIENCES = @json(collect($audienceOptions)->keyBy('value'));
    var HENALLUX_FIELDS = @json(collect($conditionFields)->keyBy('key'));
    var HENALLUX_FIELD_GROUPS = @json(collect($conditionFields)->pluck('group')->unique()->values());
    var HENALLUX_EXISTING_CONDITIONS = @json($automation?->conditions ?: null);
    // Present uniquement apres une erreur de validation ailleurs dans ce
    // formulaire (voir StoreAutomationRequest) : sans cela, les conditions
    // deja construites par l'admin disparaissaient purement et simplement au
    // retour sur la page, puisque seule la version enregistree en base
    // (ci-dessus, absente pour une automatisation pas encore creee) etait
    // jamais relue.
    var HENALLUX_OLD_CONDITIONS_JSON = @json(old('conditions_json'));

    var henalluxConditions = { groups: [] };

    // ---------- Déclencheur ----------
    function henalluxOnTriggerChange() {
        var select = document.getElementById('trigger_key');
        var meta = HENALLUX_TRIGGERS[select.value];
        var delayFields = document.getElementById('trigger-delay-fields');
        var directionField = document.getElementById('direction_field');
        var delayValueInput = document.getElementById('delay_value');
        var delayHint = document.getElementById('delay_value_hint');

        var showDelay = !! (meta && (meta.requiresDelay || meta.supportsOptionalDelay));
        delayFields.hidden = ! showDelay;

        if (meta && meta.requiresDelay) {
            // "Un évènement approche" : délai obligatoire, avant OU après la
            // date de l'évènement.
            directionField.hidden = false;
            delayValueInput.min = 1;
            delayHint.textContent = "Délai avant (ou après) la date de l'évènement.";
            if (! delayValueInput.value || delayValueInput.value === '0') {
                delayValueInput.value = 3;
            }
        } else if (meta && meta.supportsOptionalDelay) {
            // Déclencheur "bloc" (inscription créée/annulée, etc.) : délai
            // facultatif, toujours mesuré après le déclenchement réel -- 0
            // (par défaut) = envoi immédiat, comportement inchangé.
            directionField.hidden = true;
            delayValueInput.min = 0;
            delayHint.textContent = '0 = envoi immédiat, dès que l\'action se produit.';
        }

        henalluxRefreshAudienceOptions();
    }

    // ---------- Audience ----------
    function henalluxRefreshAudienceOptions() {
        var triggerMeta = HENALLUX_TRIGGERS[document.getElementById('trigger_key').value];
        var context = triggerMeta ? triggerMeta.context : null;
        var select = document.getElementById('audience_type');

        Array.prototype.forEach.call(select.options, function (option) {
            if (! option.value) { return; }
            var meta = HENALLUX_AUDIENCES[option.value];
            var incompatible = (meta.requiresProfessor && context !== 'professor') || (meta.requiresEvent && context !== 'event');
            option.hidden = incompatible;
            option.disabled = incompatible;
            if (incompatible && option.selected) { select.value = ''; }
        });
    }

    function henalluxOnAudienceChange() {
        var select = document.getElementById('audience_type');

        document.getElementById('audience-group-fields').hidden = select.value !== 'professor_group';
        document.getElementById('audience-specific-fields').hidden = select.value !== 'specific_professors';
        document.getElementById('audience-addresses-fields').hidden = select.value !== 'custom_addresses';

        henalluxFilterAudienceSections();
    }

    // N'affiche que les sections des domaines coches (mais ne masque jamais
    // une section deja cochee, pour ne pas perdre silencieusement une
    // selection existante) -- meme logique que henalluxFilterEventSections()
    // dans admin/events/_form.blade.php.
    function henalluxFilterAudienceSections() {
        var domainsField = document.getElementById('audience-domains-field');
        var sectionsField = document.getElementById('audience-sections-field');
        var noDomainHint = document.getElementById('audience-sections-no-domain');
        if (! domainsField || ! sectionsField) { return; }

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

        sectionsField.querySelectorAll('.checklist__item').forEach(function (item) {
            var checkbox = item.querySelector('input[type="checkbox"]');
            var matchesDomain = checkedDomains.indexOf(item.dataset.domain) !== -1;
            var isChecked = checkbox && checkbox.checked;
            item.style.display = (matchesDomain || isChecked) ? 'flex' : 'none';
        });
    }

    // ---------- Conditions ----------
    function henalluxAddConditionGroup() {
        henalluxConditions.groups.push({ rules: [henalluxBlankRule()] });
        henalluxRenderConditions();
    }

    function henalluxBlankRule() {
        var firstField = Object.keys(HENALLUX_FIELDS)[0];
        return { field: firstField, operator: HENALLUX_FIELDS[firstField].operators[0].value, value: '' };
    }

    function henalluxAddRuleToGroup(groupIndex) {
        henalluxConditions.groups[groupIndex].rules.push(henalluxBlankRule());
        henalluxRenderConditions();
    }

    function henalluxRemoveRule(groupIndex, ruleIndex) {
        henalluxConditions.groups[groupIndex].rules.splice(ruleIndex, 1);
        if (henalluxConditions.groups[groupIndex].rules.length === 0) {
            henalluxConditions.groups.splice(groupIndex, 1);
        }
        henalluxRenderConditions();
    }

    function henalluxRuleFieldChanged(groupIndex, ruleIndex, fieldKey) {
        var def = HENALLUX_FIELDS[fieldKey];
        henalluxConditions.groups[groupIndex].rules[ruleIndex] = {
            field: fieldKey,
            operator: def.operators[0].value,
            value: ''
        };
        henalluxRenderConditions();
    }

    function henalluxRuleOperatorChanged(groupIndex, ruleIndex, operator) {
        henalluxConditions.groups[groupIndex].rules[ruleIndex].operator = operator;
        henalluxRenderConditions();
    }

    function henalluxRuleValueChanged(groupIndex, ruleIndex, value) {
        henalluxConditions.groups[groupIndex].rules[ruleIndex].value = value;
    }

    function henalluxRenderConditions() {
        var container = document.getElementById('condition-groups');
        container.innerHTML = '';

        if (henalluxConditions.groups.length === 0) {
            var empty = document.createElement('p');
            empty.className = 'condition-empty';
            empty.textContent = 'Aucune condition définie : la règle s\'applique toujours.';
            container.appendChild(empty);
        }

        henalluxConditions.groups.forEach(function (group, groupIndex) {
            if (groupIndex > 0) {
                var connector = document.createElement('div');
                connector.className = 'condition-connector';
                connector.textContent = 'ET';
                container.appendChild(connector);
            }

            var groupEl = document.createElement('div');
            groupEl.className = 'condition-group';

            group.rules.forEach(function (rule, ruleIndex) {
                if (ruleIndex > 0) {
                    var orLabel = document.createElement('div');
                    orLabel.className = 'condition-connector';
                    orLabel.textContent = 'OU';
                    groupEl.appendChild(orLabel);
                }
                groupEl.appendChild(henalluxBuildRuleRow(group, groupIndex, rule, ruleIndex));
            });

            var addRuleBtn = document.createElement('button');
            addRuleBtn.type = 'button';
            addRuleBtn.className = 'text-link-btn';
            addRuleBtn.textContent = '+ Alternative (OU) dans ce groupe';
            addRuleBtn.onclick = function () { henalluxAddRuleToGroup(groupIndex); };
            groupEl.appendChild(addRuleBtn);

            container.appendChild(groupEl);
        });
    }

    function henalluxBuildRuleRow(group, groupIndex, rule, ruleIndex) {
        var row = document.createElement('div');
        row.className = 'condition-row';

        var fieldSelect = document.createElement('select');
        fieldSelect.setAttribute('aria-label', 'Champ de la condition');
        HENALLUX_FIELD_GROUPS.forEach(function (groupName) {
            var optgroup = document.createElement('optgroup');
            optgroup.label = groupName;
            Object.keys(HENALLUX_FIELDS).forEach(function (key) {
                if (HENALLUX_FIELDS[key].group !== groupName) { return; }
                var opt = document.createElement('option');
                opt.value = key;
                opt.textContent = HENALLUX_FIELDS[key].label;
                opt.selected = key === rule.field;
                optgroup.appendChild(opt);
            });
            fieldSelect.appendChild(optgroup);
        });
        fieldSelect.onchange = function () { henalluxRuleFieldChanged(groupIndex, ruleIndex, fieldSelect.value); };
        row.appendChild(fieldSelect);

        var def = HENALLUX_FIELDS[rule.field] || { operators: [], type: 'text' };

        var operatorSelect = document.createElement('select');
        operatorSelect.setAttribute('aria-label', 'Opérateur de la condition');
        def.operators.forEach(function (op) {
            var opt = document.createElement('option');
            opt.value = op.value;
            opt.textContent = op.label;
            opt.selected = op.value === rule.operator;
            operatorSelect.appendChild(opt);
        });
        operatorSelect.onchange = function () { henalluxRuleOperatorChanged(groupIndex, ruleIndex, operatorSelect.value); };
        row.appendChild(operatorSelect);

        var currentOperator = (def.operators.filter(function (o) { return o.value === rule.operator; })[0]) || {};
        var valueInput = null;

        // Un operateur unaire (ex: "est vrai"/"est faux", voir
        // App\Enums\ConditionOperator::isUnary()) ne prend aucune valeur : pas
        // de champ du tout, plutot qu'un texte de substitution a cote.
        if (currentOperator.unary) {
            // rien a afficher
        } else if (def.type === 'enum' && def.options) {
            valueInput = document.createElement('select');
            valueInput.setAttribute('aria-label', 'Valeur de la condition');
            Object.keys(def.options).forEach(function (optValue) {
                var opt = document.createElement('option');
                opt.value = optValue;
                opt.textContent = def.options[optValue];
                opt.selected = optValue === rule.value;
                valueInput.appendChild(opt);
            });
            valueInput.onchange = function () { henalluxRuleValueChanged(groupIndex, ruleIndex, valueInput.value); };
            if (! rule.value && Object.keys(def.options).length) {
                rule.value = Object.keys(def.options)[0];
                valueInput.value = rule.value;
            }
        } else {
            valueInput = document.createElement('input');
            valueInput.type = def.type === 'number' ? 'number' : 'text';
            valueInput.setAttribute('aria-label', 'Valeur de la condition');
            valueInput.value = rule.value || '';
            valueInput.oninput = function () { henalluxRuleValueChanged(groupIndex, ruleIndex, valueInput.value); };
        }
        if (valueInput) { row.appendChild(valueInput); }

        var removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.className = 'condition-row__remove';
        removeBtn.title = 'Retirer';
        removeBtn.setAttribute('aria-label', 'Retirer cette condition');
        removeBtn.innerHTML = '&times;';
        removeBtn.onclick = function () { henalluxRemoveRule(groupIndex, ruleIndex); };
        row.appendChild(removeBtn);

        return row;
    }

    // ---------- Aperçu du template choisi ----------
    function henalluxOnTemplateChange() {
        var select = document.getElementById('email_template_id');
        var option = select.options[select.selectedIndex];
        var preview = document.getElementById('action-preview');

        if (! option || ! option.value) {
            preview.hidden = true;
            return;
        }

        document.getElementById('action-preview-subject').textContent = 'Chargement de l\'aperçu...';
        document.getElementById('action-preview-body').textContent = '';
        preview.hidden = false;

        fetch(option.dataset.previewUrl)
            .then(function (res) {
                if (! res.ok) { throw new Error('HTTP ' + res.status); }
                return res.json();
            })
            .then(function (data) {
                var bodyEl = document.getElementById('action-preview-body');
                document.getElementById('action-preview-subject').textContent = data.subject;
                // "isHtml" (voir App\Enums\EmailBodyFormat) : un template
                // produit par l'editeur enrichi est du HTML pret a afficher ;
                // un template jamais rouvert depuis cet editeur reste en
                // texte brut (retours a la ligne simules par white-space).
                if (data.isHtml) {
                    bodyEl.style.whiteSpace = '';
                    bodyEl.innerHTML = data.body;
                } else {
                    bodyEl.style.whiteSpace = 'pre-line';
                    bodyEl.textContent = data.body;
                }
            })
            .catch(function () {
                // Erreur visible plutot que de masquer silencieusement
                // l'apercu : sans ca, l'admin ne pouvait pas savoir si son
                // choix de template n'avait tout simplement pas ete pris en
                // compte ou si quelque chose s'etait reellement mal passe.
                document.getElementById('action-preview-subject').textContent = '';
                document.getElementById('action-preview-body').textContent = "Aperçu indisponible pour le moment. Réessayez, ou vérifiez ce template directement.";
            });
    }

    // ---------- Initialisation / soumission ----------
    document.querySelector('form').addEventListener('submit', function () {
        document.getElementById('conditions_json').value = henalluxConditions.groups.length ? JSON.stringify(henalluxConditions) : '';
    });

    document.addEventListener('DOMContentLoaded', function () {
        if (HENALLUX_OLD_CONDITIONS_JSON) {
            try {
                var parsed = JSON.parse(HENALLUX_OLD_CONDITIONS_JSON);
                if (parsed && parsed.groups) {
                    henalluxConditions = parsed;
                }
            } catch (e) {
                // JSON invalide (ne devrait jamais arriver, ce champ n'est
                // jamais rempli a la main) : on retombe sur l'etat par defaut
                // plutot que de bloquer l'affichage de la page.
            }
        } else if (HENALLUX_EXISTING_CONDITIONS && HENALLUX_EXISTING_CONDITIONS.groups) {
            henalluxConditions = HENALLUX_EXISTING_CONDITIONS;
        }
        henalluxRenderConditions();
        henalluxOnTriggerChange();
        henalluxOnAudienceChange();
        henalluxOnTemplateChange();
    });
</script>
