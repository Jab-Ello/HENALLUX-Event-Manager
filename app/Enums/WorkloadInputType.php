<?php

namespace App\Enums;

/**
 * Façon dont la charge de travail d'un professeur a été encodée par l'admin :
 * - Tenths : en dixièmes de temps plein (ex : 7,5/10ème), le nombre
 *   d'évènements requis est alors dérivé automatiquement du barème (voir
 *   WorkloadService).
 * - Events : un nombre d'évènements requis par an, saisi directement.
 */
enum WorkloadInputType: string
{
    case Tenths = 'tenths';
    case Events = 'events';

    public function label(): string
    {
        return match ($this) {
            self::Tenths => 'En dixièmes (ex : 7,5/10ème)',
            self::Events => "En nombre d'évènements",
        };
    }
}
