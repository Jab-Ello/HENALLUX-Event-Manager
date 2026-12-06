<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventStand;

class EventStandService
{
    public function create(Event $event, array $data): EventStand
    {
        $stand = $event->stands()->create($this->attributes($data));

        $this->syncTags($stand, $data);

        return $stand;
    }

    public function update(EventStand $stand, array $data): EventStand
    {
        $stand->update($this->attributes($data));

        $this->syncTags($stand, $data);

        return $stand->fresh();
    }

    public function delete(EventStand $stand): void
    {
        $stand->delete();
    }

    /**
     * Cree/modifie/supprime les stands soumis directement avec l'evenement
     * (voir events/_form.blade.php, meme principe que syncTimeSlots() dans
     * App\Services\EventService) : les lignes portant un 'id' existant sont
     * mises a jour, les autres creees, celles qui ont disparu supprimees.
     *
     * Ne touche PAS l'eligibilite (open_to_all/domaines/sections) d'un stand
     * DEJA existant : ce formulaire simplifie ne l'expose pas, et l'ecraser
     * silencieusement effacerait un reglage fait depuis la page dediee du
     * stand (voir EventStandController/UpdateEventStandRequest, toujours
     * disponible pour ce reglage plus fin). Un stand nouvellement cree ici
     * est ouvert a tous par defaut -- a restreindre ensuite depuis sa page
     * dediee si necessaire.
     */
    public function syncStands(Event $event, array $standsData): void
    {
        $keptIds = [];

        foreach ($standsData as $data) {
            if (blank($data['name'] ?? null)) {
                continue;
            }

            $attributes = [
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'min_profs' => $data['min_profs'] ?? null,
                'max_profs' => $data['max_profs'] ?? null,
                'opens_at' => $data['opens_at'] ?? null,
                'closes_at' => $data['closes_at'] ?? null,
            ];

            $stand = ! empty($data['id']) ? $event->stands()->find($data['id']) : null;

            if ($stand) {
                $stand->update($attributes);
                $keptIds[] = $stand->id;
            } else {
                $keptIds[] = $event->stands()->create($attributes + ['open_to_all' => true])->id;
            }
        }

        $event->stands()->whereNotIn('id', $keptIds)->delete();
    }

    private function attributes(array $data): array
    {
        return [
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'min_profs' => $data['min_profs'] ?? null,
            'max_profs' => $data['max_profs'] ?? null,
            'opens_at' => $data['opens_at'] ?? null,
            'closes_at' => $data['closes_at'] ?? null,
            'open_to_all' => $data['open_to_all'] ?? false,
        ];
    }

    private function syncTags(EventStand $stand, array $data): void
    {
        $stand->domains()->sync($data['domain_ids'] ?? []);
        $stand->sections()->sync($data['section_ids'] ?? []);
    }
}
