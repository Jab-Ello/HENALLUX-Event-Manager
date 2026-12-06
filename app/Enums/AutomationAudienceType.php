<?php

namespace App\Enums;

/**
 * POUR QUI ? -- public d'une automatisation (voir App\Models\Automation),
 * volontairement indépendant du déclencheur (voir
 * App\Services\Automation\AudienceResolver). audience_config porte les
 * paramètres propres à chaque type (voir description()).
 */
enum AutomationAudienceType: string
{
    // Le professeur au cœur de l'action qui a déclenché l'automatisation
    // (celui qui s'inscrit, se désinscrit, complète sa charge). N'a de sens
    // que pour un déclencheur qui porte un professeur dans son contexte.
    case TriggeringProfessor = 'triggering_professor';

    // L'administrateur/professeur ayant créé l'évènement concerné.
    case EventOrganizer = 'event_organizer';

    // Les professeurs actuellement inscrits (inscription active) à
    // l'évènement concerné par le déclencheur.
    case EventRegistrants = 'event_registrants';

    // Tout professeur ayant au moins une inscription active, tous
    // évènements confondus.
    case AllActiveProfessors = 'all_active_professors';

    // Les professeurs d'un domaine et/ou d'une section donnes.
    case ProfessorGroup = 'professor_group';

    // Une selection explicite de professeurs.
    case SpecificProfessors = 'specific_professors';

    // Des adresses e-mail libres.
    case CustomAddresses = 'custom_addresses';

    public function label(): string
    {
        return match ($this) {
            self::TriggeringProfessor => 'Le professeur concerné',
            self::EventOrganizer => "L'organisateur de l'évènement",
            self::EventRegistrants => 'Les professeurs inscrits à cet évènement',
            self::AllActiveProfessors => 'Tous les professeurs actifs',
            self::ProfessorGroup => 'Un groupe (domaine / section)',
            self::SpecificProfessors => 'Des professeurs spécifiques',
            self::CustomAddresses => 'Des adresses e-mail précises',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::TriggeringProfessor => "Le professeur à l'origine de l'action (celui qui s'inscrit, se désinscrit...).",
            self::EventOrganizer => "L'utilisateur qui a créé l'évènement concerné.",
            self::EventRegistrants => "Toutes les inscriptions actives au moment de l'envoi (les désinscrits sont automatiquement exclus).",
            self::AllActiveProfessors => 'Tout professeur ayant au moins une inscription active, tous évènements confondus.',
            self::ProfessorGroup => "Les professeurs d'un domaine et/ou d'une section, quelle que soit leur inscription.",
            self::SpecificProfessors => 'Une sélection de professeurs, choisis un par un.',
            self::CustomAddresses => 'Des adresses e-mail saisies librement, avec ou sans compte dans la plateforme.',
        };
    }

    /**
     * Cette audience n'a de sens que si le contexte du déclenchement porte
     * bien un professeur/évènement (ex: TriggeringProfessor n'est pas
     * proposable pour un déclencheur "manuel" qui n'a pas de sujet).
     */
    public function requiresEventContext(): bool
    {
        return in_array($this, [self::EventOrganizer, self::EventRegistrants], true);
    }

    public function requiresProfessorContext(): bool
    {
        return $this === self::TriggeringProfessor;
    }
}
