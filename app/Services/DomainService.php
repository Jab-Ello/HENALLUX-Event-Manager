<?php

namespace App\Services;

use App\Models\Domain;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class DomainService
{
    public function create(array $data): Domain
    {
        $domain = Domain::create([
            'name' => $data['name'],
        ]);

        $this->syncProfesseurs($domain, $data['professeur_ids'] ?? []);

        return $domain;
    }

    public function update(Domain $domain, array $data): Domain
    {
        $domain->update([
            'name' => $data['name'],
        ]);

        $this->syncProfesseurs($domain, $data['professeur_ids'] ?? []);

        return $domain->fresh();
    }

    public function delete(Domain $domain): void
    {
        if ($domain->users()->exists() || $domain->events()->exists()) {
            throw ValidationException::withMessages([
                'domain' => 'Impossible de supprimer ce domaine : des professeurs ou des évènements y sont encore rattachés.',
            ]);
        }

        $domain->delete();
    }

    /**
     * Rattache au domaine tous les professeurs cochés (venant éventuellement
     * d'un autre domaine), et détache ceux qui étaient dans ce domaine mais
     * ne sont plus cochés. Les comptes administrateurs ne sont jamais
     * concernés par cette synchronisation.
     */
    private function syncProfesseurs(Domain $domain, array $professeurIds): void
    {
        User::query()
            ->professeurs()
            ->whereIn('id', $professeurIds)
            ->update(['domain_id' => $domain->id]);

        User::query()
            ->professeurs()
            ->where('domain_id', $domain->id)
            ->whereNotIn('id', $professeurIds)
            ->update(['domain_id' => null]);
    }
}
