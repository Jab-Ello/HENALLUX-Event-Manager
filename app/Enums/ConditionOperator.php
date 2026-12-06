<?php

namespace App\Enums;

/**
 * Operateur utilisable dans une regle de condition (voir
 * App\Services\Automation\ConditionEvaluator). Chaque champ du registre
 * (voir App\Support\Automation\ConditionFieldRegistry) declare la sous-liste
 * d'operateurs pertinents pour son type (texte, nombre, booleen, enum).
 */
enum ConditionOperator: string
{
    case Equals = 'equals';
    case NotEquals = 'not_equals';
    case GreaterThan = 'greater_than';
    case GreaterOrEqual = 'greater_or_equal';
    case LessThan = 'less_than';
    case LessOrEqual = 'less_or_equal';
    case Contains = 'contains';
    case IsTrue = 'is_true';
    case IsFalse = 'is_false';

    public function label(): string
    {
        return match ($this) {
            self::Equals => 'est égal à',
            self::NotEquals => "n'est pas égal à",
            self::GreaterThan => 'est supérieur à',
            self::GreaterOrEqual => 'est supérieur ou égal à',
            self::LessThan => 'est inférieur à',
            self::LessOrEqual => 'est inférieur ou égal à',
            self::Contains => 'contient',
            self::IsTrue => 'est vrai',
            self::IsFalse => 'est faux',
        };
    }

    /**
     * Vrai pour les operateurs qui ne demandent pas de valeur de comparaison
     * saisie par l'utilisateur (ex: "est vrai").
     */
    public function isUnary(): bool
    {
        return in_array($this, [self::IsTrue, self::IsFalse], true);
    }

    public function evaluate(mixed $actual, mixed $expected): bool
    {
        return match ($this) {
            self::Equals => $this->normalize($actual) == $this->normalize($expected),
            self::NotEquals => $this->normalize($actual) != $this->normalize($expected),
            self::GreaterThan => is_numeric($actual) && is_numeric($expected) && (float) $actual > (float) $expected,
            self::GreaterOrEqual => is_numeric($actual) && is_numeric($expected) && (float) $actual >= (float) $expected,
            self::LessThan => is_numeric($actual) && is_numeric($expected) && (float) $actual < (float) $expected,
            self::LessOrEqual => is_numeric($actual) && is_numeric($expected) && (float) $actual <= (float) $expected,
            self::Contains => is_string($actual) && is_string($expected) && str_contains(mb_strtolower($actual), mb_strtolower($expected)),
            self::IsTrue => (bool) $actual === true,
            self::IsFalse => (bool) $actual === false,
        };
    }

    private function normalize(mixed $value): mixed
    {
        if ($value instanceof \BackedEnum) {
            return $value->value;
        }

        return is_bool($value) ? ($value ? '1' : '0') : (string) $value;
    }

    /**
     * @return array<int, self>
     */
    public static function forType(string $type): array
    {
        return match ($type) {
            'boolean' => [self::IsTrue, self::IsFalse],
            'number' => [self::Equals, self::NotEquals, self::GreaterThan, self::GreaterOrEqual, self::LessThan, self::LessOrEqual],
            'text' => [self::Equals, self::NotEquals, self::Contains],
            default => [self::Equals, self::NotEquals],
        };
    }
}
