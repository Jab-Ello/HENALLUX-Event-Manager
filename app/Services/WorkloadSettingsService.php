<?php

namespace App\Services;

use App\Models\WorkloadSetting;
use InvalidArgumentException;

/**
 * Point d'accès unique au barème des charges de travail (voir WorkloadSetting
 * et la page admin "Configuration du site" -- section "Barème des charges de
 * travail") : combien d'ÉVÈNEMENTS un professeur doit-il rejoindre selon son
 * palier de charge. Seule source de vérité, ce qui évite le malentendu entre
 * plusieurs personnes sur "combien d'évènements" représente chaque palier.
 */
class WorkloadSettingsService
{
    /** Mémoïsé le temps de la requête : évite une requête SQL par appel. */
    private ?WorkloadSetting $cached = null;

    public function current(): WorkloadSetting
    {
        return $this->cached ??= WorkloadSetting::query()->first() ?? WorkloadSetting::create([
            'tier_full_events' => 4,
            'tier_upper_events' => 3,
            'tier_half_events' => 2,
            'tier_biennial_events' => 1,
        ]);
    }

    public function update(array $data): WorkloadSetting
    {
        $settings = $this->current();
        $settings->fill($data)->save();

        $this->cached = $settings->fresh();

        return $this->cached;
    }

    /**
     * Nombre d'évènements requis pour le palier de charge de travail donné
     * (voir WorkloadService::requiredEventsForTenths(), seul appelant).
     */
    public function tierEvents(string $tier): int
    {
        $column = match ($tier) {
            'full' => 'tier_full_events',
            'upper' => 'tier_upper_events',
            'half' => 'tier_half_events',
            'biennial' => 'tier_biennial_events',
            default => throw new InvalidArgumentException("Palier de charge inconnu : {$tier}"),
        };

        return $this->current()->{$column};
    }

    /**
     * Les 4 paliers avec leur libellé fixe (catégorie métier, non
     * configurable) et leur nombre d'évènements actuel (configurable) --
     * pour affichage sur le formulaire de configuration.
     *
     * @return array<string, array{label: string, events: int}>
     */
    public function tiersForDisplay(): array
    {
        $settings = $this->current();

        return [
            'full' => ['label' => '10/10ème', 'events' => $settings->tier_full_events],
            'upper' => ['label' => 'Entre 5/10ème et 10/10ème', 'events' => $settings->tier_upper_events],
            'half' => ['label' => '5/10ème', 'events' => $settings->tier_half_events],
            'biennial' => ['label' => 'Moins de 5/10ème (cycle de 2 ans)', 'events' => $settings->tier_biennial_events],
        ];
    }
}
