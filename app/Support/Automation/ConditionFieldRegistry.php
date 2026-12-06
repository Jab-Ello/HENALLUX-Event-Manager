<?php

namespace App\Support\Automation;

use App\Enums\ComplianceStatus;
use App\Models\Domain;
use App\Models\Event;
use App\Models\Registration;
use App\Models\Section;
use App\Models\User;
use App\Services\WorkloadService;

/**
 * Registre des champs utilisables dans le moteur de conditions (SI ?, voir
 * App\Services\Automation\ConditionEvaluator) -- LE meme registre sert aussi
 * a peupler les listes deroulantes du generateur de regles (voir
 * AutomationController::formData()).
 *
 * Ajouter un champ de condition = ajouter une entree ici (cle, libelle,
 * type, et un resolveur qui lit la valeur dans le contexte structure
 * partage par tout le moteur -- voir App\Services\Automation\AutomationEngine::buildContext()).
 * Aucune autre partie du moteur n'a besoin de changer.
 */
class ConditionFieldRegistry
{
    /**
     * @return array<string, array{label: string, type: string, group: string, options?: array<string, string>, resolve: \Closure}>
     */
    public static function all(): array
    {
        return [
            'event.registration_open' => [
                'label' => 'Inscriptions ouvertes',
                'type' => 'boolean',
                'group' => 'Évènement',
                'resolve' => fn (array $ctx) => (bool) self::event($ctx)?->registration_open,
            ],
            'event.has_stands' => [
                'label' => 'Propose des stands',
                'type' => 'boolean',
                'group' => 'Évènement',
                'resolve' => fn (array $ctx) => (bool) self::event($ctx)?->hasStands(),
            ],
            'event.open_to_all' => [
                'label' => 'Ouvert à tous les domaines/sections',
                'type' => 'boolean',
                'group' => 'Évènement',
                'resolve' => fn (array $ctx) => self::event($ctx)
                    ? ! self::event($ctx)->hasDomainTags() && ! self::event($ctx)->hasSectionTags()
                    : null,
            ],
            'event.is_weekend' => [
                // Combine avec l'operateur "est faux" (voir App\Enums\ConditionOperator)
                // pour obtenir "n'est pas en weekend" : ex. SI Tombe un week-end
                // est faux ALORS envoyer le mail.
                'label' => 'Tombe un week-end (samedi ou dimanche)',
                'type' => 'boolean',
                'group' => 'Évènement',
                'resolve' => fn (array $ctx) => self::event($ctx)?->event_date?->isWeekend(),
            ],
            'registration.status' => [
                'label' => "Statut de l'inscription",
                'type' => 'enum',
                'group' => 'Inscription',
                'options' => ['active' => 'Active', 'cancelled' => 'Annulée'],
                'resolve' => fn (array $ctx) => self::registration($ctx)?->status?->value,
            ],
            'registration.source' => [
                'label' => "Origine de l'inscription",
                'type' => 'enum',
                'group' => 'Inscription',
                'options' => ['self' => 'Le professeur lui-même', 'admin' => 'Un administrateur'],
                'resolve' => fn (array $ctx) => self::registration($ctx)?->registered_by?->value,
            ],
            'professor.domain' => [
                'label' => 'Domaine du professeur',
                // Liste fermee (id => nom), pas du texte libre : on compare
                // l'identifiant du domaine, jamais son nom (reste correct si
                // un domaine est renomme par la suite).
                'type' => 'enum',
                'group' => 'Professeur',
                'options' => Domain::query()->orderBy('name')->pluck('name', 'id')->all(),
                'resolve' => fn (array $ctx) => self::professor($ctx)?->domain_id,
            ],
            'professor.section' => [
                'label' => 'Section du professeur',
                'type' => 'enum',
                'group' => 'Professeur',
                'options' => Section::query()->with('domain')->orderBy('name')->get()
                    ->mapWithKeys(fn (Section $section) => [
                        $section->id => $section->domain ? "{$section->name} ({$section->domain->name})" : $section->name,
                    ])
                    ->all(),
                'resolve' => fn (array $ctx) => self::professor($ctx)?->section_id,
            ],
            'professor.workload_status' => [
                'label' => 'Charge du professeur',
                'type' => 'enum',
                'group' => 'Professeur',
                'options' => [
                    ComplianceStatus::Compliant->value => ComplianceStatus::Compliant->label(),
                    ComplianceStatus::InProgress->value => ComplianceStatus::InProgress->label(),
                    ComplianceStatus::NotStarted->value => ComplianceStatus::NotStarted->label(),
                ],
                'resolve' => function (array $ctx) {
                    $professor = self::professor($ctx);

                    if (! $professor) {
                        return null;
                    }

                    return app(WorkloadService::class)->summaryFor($professor)['status']?->value;
                },
            ],
        ];
    }

    public static function get(string $field): ?array
    {
        return self::all()[$field] ?? null;
    }

    /**
     * Resout la valeur reelle d'un champ pour un contexte donne (utilise a
     * la fois par le moteur de conditions et par le rendu de variables --
     * voir App\Services\Automation\VariableRenderer).
     */
    public static function resolve(string $field, array $context): mixed
    {
        $definition = self::get($field);

        return $definition ? ($definition['resolve'])($context) : null;
    }

    private static function event(array $ctx): ?Event
    {
        return $ctx['event'] ?? null;
    }

    private static function registration(array $ctx): ?Registration
    {
        return $ctx['registration'] ?? null;
    }

    private static function professor(array $ctx): ?User
    {
        return $ctx['professor'] ?? null;
    }
}
