<?php

namespace App\Services\Automation;

use App\Enums\ConditionOperator;
use App\Support\Automation\ConditionFieldRegistry;

/**
 * SI ? -- evalue l'arbre de conditions d'une automatisation (voir
 * App\Models\Automation::conditions) contre un contexte structure (voir
 * App\Services\Automation\AutomationEngine::buildContext()).
 *
 * Format : {"groups": [{"rules": [{"field":.., "operator":.., "value":..}, ...]}, ...]}
 * -- les regles d'un groupe sont combinees en OU, les groupes entre eux en
 * ET. Permet d'exprimer "(A OU B) ET C" avec deux groupes : [A, B] et [C].
 * Aucune condition (null ou groupes vides) = toujours vrai.
 *
 * Extensible : ajouter un champ ou un operateur se fait uniquement dans
 * ConditionFieldRegistry / ConditionOperator, jamais ici.
 */
class ConditionEvaluator
{
    public function evaluate(?array $conditions, array $context): bool
    {
        $groups = $conditions['groups'] ?? [];

        if (empty($groups)) {
            return true;
        }

        foreach ($groups as $group) {
            if (! $this->evaluateGroup($group, $context)) {
                return false;
            }
        }

        return true;
    }

    private function evaluateGroup(array $group, array $context): bool
    {
        $rules = $group['rules'] ?? [];

        if (empty($rules)) {
            return true;
        }

        foreach ($rules as $rule) {
            if ($this->evaluateRule($rule, $context)) {
                return true;
            }
        }

        return false;
    }

    private function evaluateRule(array $rule, array $context): bool
    {
        $field = $rule['field'] ?? null;
        $operatorKey = $rule['operator'] ?? null;

        if (! $field || ! $operatorKey || ! ConditionFieldRegistry::get($field)) {
            // Champ/operateur inconnu (ex: template reference un champ
            // supprime depuis) : ne bloque jamais silencieusement l'envoi,
            // mais ne le declenche pas non plus a tort -- on ignore la regle.
            return false;
        }

        $operator = ConditionOperator::tryFrom($operatorKey);

        if (! $operator) {
            return false;
        }

        $actual = ConditionFieldRegistry::resolve($field, $context);

        return $operator->evaluate($actual, $rule['value'] ?? null);
    }
}
