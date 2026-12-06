<?php

namespace App\Enums;

/**
 * Statut d'un professeur par rapport à son nombre d'évènements requis.
 */
enum ComplianceStatus: string
{
    // A rempli (ou dépassé) le nombre d'évènements requis pour la période en cours.
    case Compliant = 'compliant';
    // S'est inscrit à au moins un évènement, mais n'a pas encore atteint son quota.
    case InProgress = 'in_progress';
    // Ne s'est inscrit à aucun évènement pour la période en cours.
    case NotStarted = 'not_started';

    public function label(): string
    {
        return match ($this) {
            self::Compliant => 'Charge respectée',
            self::InProgress => 'À compléter',
            self::NotStarted => 'Aucune inscription',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Compliant => 'badge badge-success',
            self::InProgress => 'badge badge-warning',
            self::NotStarted => 'badge badge-danger',
        };
    }
}
