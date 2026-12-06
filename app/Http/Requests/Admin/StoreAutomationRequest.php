<?php

namespace App\Http\Requests\Admin;

use App\Enums\AutomationAudienceType;
use App\Enums\AutomationTriggerType;
use App\Enums\ConditionOperator;
use App\Enums\ReminderDelayUnit;
use App\Support\Automation\AddressListParser;
use App\Support\Automation\ConditionFieldRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validation d'une automatisation (création et modification) : QUAND / SI /
 * POUR / ALORS. Les champs de conditions/audience arrivent en JSON depuis le
 * générateur de règles (voir resources/views/admin/mails/automations/_form.blade.php) --
 * withValidator() vérifie la cohérence croisée que de simples règles
 * "required_if" ne peuvent pas exprimer (ex: un déclencheur "event_approaching"
 * exige un délai, une audience "specific_professors" exige une sélection).
 */
class StoreAutomationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $conditions = $this->input('conditions_json');

        if (is_string($conditions) && $conditions !== '') {
            $decoded = json_decode($conditions, true);
            $this->merge(['conditions' => is_array($decoded) ? $decoded : null]);
        } else {
            $this->merge(['conditions' => null]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'enabled' => ['required', 'boolean'],

            'trigger_key' => ['required', Rule::enum(AutomationTriggerType::class)],
            // min:0 : un déclencheur "bloc" (inscription, etc.) accepte un
            // délai facultatif dont 0 signifie "immédiat" (voir
            // AutomationTriggerType::supportsOptionalDelay()) -- seul
            // "event_approaching" impose un délai strictement positif,
            // vérifié ci-dessous dans withValidator().
            'delay_value' => ['nullable', 'integer', 'min:0', 'max:365'],
            'delay_unit' => ['nullable', Rule::enum(ReminderDelayUnit::class)],
            'direction' => ['nullable', Rule::in(['before', 'after'])],

            'conditions' => ['nullable', 'array'],
            'conditions.groups' => ['nullable', 'array'],
            'conditions.groups.*.rules' => ['nullable', 'array'],
            'conditions.groups.*.rules.*.field' => ['required_with:conditions.groups.*.rules.*.operator', 'string'],
            'conditions.groups.*.rules.*.operator' => ['required_with:conditions.groups.*.rules.*.field', 'string'],
            'conditions.groups.*.rules.*.value' => ['nullable'],

            'audience_type' => ['required', Rule::enum(AutomationAudienceType::class)],
            'domain_ids' => ['nullable', 'array'],
            'domain_ids.*' => ['integer', 'exists:domains,id'],
            'section_ids' => ['nullable', 'array'],
            'section_ids.*' => ['integer', 'exists:sections,id'],
            'user_ids' => ['nullable', 'array'],
            'user_ids.*' => ['integer', 'exists:users,id'],
            'addresses' => ['nullable', 'string'],

            'email_template_id' => ['required', 'integer', 'exists:email_templates,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $trigger = AutomationTriggerType::tryFrom((string) $this->input('trigger_key'));
            $audience = AutomationAudienceType::tryFrom((string) $this->input('audience_type'));

            if ($trigger?->requiresDelayConfig()) {
                if (! $this->input('delay_value')) {
                    $validator->errors()->add('delay_value', 'Veuillez indiquer un délai.');
                }
                if (! $this->input('delay_unit')) {
                    $validator->errors()->add('delay_unit', "Veuillez indiquer l'unité du délai.");
                }
            } elseif ($trigger?->supportsOptionalDelay() && (int) $this->input('delay_value', 0) > 0 && ! $this->input('delay_unit')) {
                // Délai facultatif (0 = immédiat, valeur par défaut) : dès
                // qu'une valeur positive est saisie, l'unité devient requise.
                $validator->errors()->add('delay_unit', "Veuillez indiquer l'unité du délai.");
            }

            if ($audience) {
                $this->validateAudienceRequirements($validator, $trigger, $audience);
            }

            $this->validateConditionRules($validator);
        });
    }

    private function validateAudienceRequirements(Validator $validator, ?AutomationTriggerType $trigger, AutomationAudienceType $audience): void
    {
        // Une audience déduite d'un professeur/évènement du contexte n'a de
        // sens que pour un déclencheur qui en porte un dans son contexte
        // (voir AutomationTriggerType::subjectModel()) -- un déclencheur
        // "manual" ou "event_created" (pas de professeur) ne peut pas
        // proposer "Le professeur concerné", par exemple.
        if ($audience->requiresProfessorContext() && ! in_array($trigger, [
            AutomationTriggerType::RegistrationCreated,
            AutomationTriggerType::RegistrationCancelled,
            AutomationTriggerType::WorkloadCompleted,
        ], true)) {
            $validator->errors()->add('audience_type', "Cette audience nécessite un déclencheur lié à un professeur.");
        }

        if ($audience->requiresEventContext() && ! in_array($trigger, [
            AutomationTriggerType::EventCreated,
            AutomationTriggerType::EventApproaching,
        ], true)) {
            $validator->errors()->add('audience_type', "Cette audience nécessite un déclencheur lié à un évènement.");
        }

        if ($audience === AutomationAudienceType::SpecificProfessors && empty($this->input('user_ids'))) {
            $validator->errors()->add('user_ids', 'Veuillez sélectionner au moins un professeur.');
        }

        if ($audience === AutomationAudienceType::ProfessorGroup
            && empty($this->input('domain_ids'))
            && empty($this->input('section_ids'))) {
            $validator->errors()->add('domain_ids', 'Veuillez choisir au moins un domaine ou une section.');
        }

        if ($audience === AutomationAudienceType::CustomAddresses) {
            $parsed = AddressListParser::parse((string) $this->input('addresses', ''));

            if (empty($parsed)) {
                $validator->errors()->add('addresses', 'Veuillez indiquer au moins une adresse e-mail.');
            } else {
                foreach ($parsed as $line => $entry) {
                    if (! $entry['email'] || ! filter_var($entry['email'], FILTER_VALIDATE_EMAIL)) {
                        $validator->errors()->add('addresses', "Ligne invalide : \"{$line}\" n'est pas une adresse e-mail valide.");
                    }
                }
            }
        }
    }

    private function validateConditionRules(Validator $validator): void
    {
        $groups = $this->input('conditions.groups', []);

        foreach ($groups as $groupIndex => $group) {
            foreach (($group['rules'] ?? []) as $ruleIndex => $rule) {
                $field = $rule['field'] ?? null;
                $definition = $field ? ConditionFieldRegistry::get($field) : null;

                if (! $definition) {
                    $validator->errors()->add("conditions.groups.{$groupIndex}.rules.{$ruleIndex}.field", 'Champ de condition inconnu.');

                    continue;
                }

                $operator = ConditionOperator::tryFrom((string) ($rule['operator'] ?? ''));
                $allowed = ConditionOperator::forType($definition['type']);

                if (! $operator || ! in_array($operator, $allowed, true)) {
                    $validator->errors()->add("conditions.groups.{$groupIndex}.rules.{$ruleIndex}.operator", 'Opérateur invalide pour ce champ.');
                }
            }
        }
    }
}
