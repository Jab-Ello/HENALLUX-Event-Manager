<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Enums\WorkloadInputType;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Gestion des comptes professeurs (et administrateurs) par l'admin.
 * Un mot de passe aleatoire et inutilisable est genere a la creation : la
 * connexion se fait exclusivement via SSO Keycloak (voir
 * Auth\KeycloakSsoController) une fois le compte cree -- Keycloak
 * retrouve le compte par son e-mail et connecte directement la personne,
 * sans etape de complement de profil puisque domaine/section/charge sont
 * deja renseignes ici.
 */
class ProfesseurService
{
    public function create(array $data): User
    {
        return User::create([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'password' => Hash::make(Str::random(40)),
            'role' => $data['role'] ?? UserRole::Professeur,
            'domain_id' => $data['domain_id'] ?? null,
            'section_id' => $data['section_id'] ?? null,
            'workload_input_type' => $data['workload_input_type'] ?? null,
            'workload_tenths' => $data['workload_input_type'] === WorkloadInputType::Tenths->value
                ? $data['workload_tenths'] : null,
            'workload_events_override' => $data['workload_input_type'] === WorkloadInputType::Events->value
                ? $data['workload_events_override'] : null,
            'workload_cycle_reference_year' => $data['workload_cycle_reference_year'] ?? null,
        ]);
    }

    public function update(User $user, array $data): User
    {
        $user->update([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'role' => $data['role'] ?? $user->role,
            'domain_id' => $data['domain_id'] ?? null,
            'section_id' => $data['section_id'] ?? null,
            'workload_input_type' => $data['workload_input_type'] ?? null,
            'workload_tenths' => ($data['workload_input_type'] ?? null) === WorkloadInputType::Tenths->value
                ? $data['workload_tenths'] : null,
            'workload_events_override' => ($data['workload_input_type'] ?? null) === WorkloadInputType::Events->value
                ? $data['workload_events_override'] : null,
            'workload_cycle_reference_year' => $data['workload_cycle_reference_year'] ?? null,
        ]);

        return $user->fresh();
    }

    public function delete(User $user): void
    {
        $user->delete();
    }

    /**
     * Finalise la creation d'un compte apres une premiere connexion SSO
     * Keycloak (voir Auth\KeycloakSsoController) : l'identite (nom,
     * prenom, e-mail) vient de Keycloak -- deja verifiee comme appartenant
     * au domaine de l'ecole avant d'arriver ici -- seul le "profil metier"
     * (domaine/section/charge) reste a renseigner par l'interesse. Un mot de
     * passe aleatoire et inutilisable est genere (comme create()) :
     * l'authentification passe exclusivement par Keycloak, la colonne
     * password reste seulement non nulle en base par contrainte du modele.
     */
    public function registerViaSso(array $ssoIdentity, array $profileData): User
    {
        return User::create([
            'first_name' => $ssoIdentity['first_name'],
            'last_name' => $ssoIdentity['last_name'],
            'email' => $ssoIdentity['email'],
            'password' => Hash::make(Str::random(40)),
            'role' => UserRole::Professeur,
            'domain_id' => $profileData['domain_id'],
            'section_id' => $profileData['section_id'] ?? null,
            'workload_input_type' => WorkloadInputType::Tenths,
            'workload_tenths' => $profileData['workload_tenths'],
            'workload_events_override' => null,
            'workload_cycle_reference_year' => null,
        ]);
    }
}
