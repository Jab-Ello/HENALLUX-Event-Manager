<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\WorkloadInputType;
use App\Models\Domain;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Quelques comptes professeurs de demonstration, avec des charges variees,
 * pour illustrer les differents statuts du tableau de bord de conformite.
 */
class DemoProfesseurSeeder extends Seeder
{
    public function run(): void
    {
        $technique = Domain::where('name', 'Technique')->first();
        $economique = Domain::where('name', 'Économique')->first();

        $professeurs = [
            ['Julie', 'Dubois', $technique, 10],
            ['Marc', 'Lefevre', $technique, 7.5],
            ['Sophie', 'Martin', $technique, 5],
            ['Nicolas', 'Petit', $technique, 3],
            ['Claire', 'Simon', $economique, 10],
            ['Thomas', 'Laurent', $economique, 8],
            ['Isabelle', 'Michel', $economique, 5],
            ['David', 'Garcia', $economique, 2],
        ];

        foreach ($professeurs as [$firstName, $lastName, $domain, $tenths]) {
            User::firstOrCreate(
                ['email' => strtolower($firstName.'.'.$lastName).'@henallux.be'],
                [
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                    'role' => UserRole::Professeur,
                    'domain_id' => $domain->id,
                    'workload_input_type' => WorkloadInputType::Tenths,
                    'workload_tenths' => $tenths,
                ]
            );
        }
    }
}
