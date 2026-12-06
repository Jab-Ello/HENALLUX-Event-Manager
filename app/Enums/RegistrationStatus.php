<?php

namespace App\Enums;

enum RegistrationStatus: string
{
    case Active = 'active';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Inscrit',
            self::Cancelled => 'Désinscrit',
        };
    }
}
