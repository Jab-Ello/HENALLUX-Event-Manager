<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Vérifie qu'une adresse e-mail se termine bien par le domaine de l'école
 * (configurable via henallux.email_domain, "henallux.be" par défaut).
 */
class HenalluxEmail implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $domain = config('henallux.email_domain', 'henallux.be');

        if (! is_string($value) || ! str_ends_with(strtolower($value), '@'.strtolower($domain))) {
            $fail("Le champ :attribute doit être une adresse e-mail se terminant par @{$domain}.");
        }
    }
}
