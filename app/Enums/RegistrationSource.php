<?php

namespace App\Enums;

/**
 * Qui est a l'origine de l'inscription. Rappel important des specifications :
 * un professeur peut s'inscrire lui-meme, mais seul un administrateur peut
 * desinscrire (annuler) une inscription.
 */
enum RegistrationSource: string
{
    case Self = 'self';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Self => 'Inscription par le professeur',
            self::Admin => "Inscription par l'administrateur",
        };
    }
}
