<?php

namespace Database\Seeders;

use App\Enums\RegistrationSource;
use App\Enums\RegistrationStatus;
use App\Models\Domain;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Quelques évènements de démonstration, avec des inscriptions déjà en place
 * pour certains professeurs, afin d'illustrer le tableau de bord.
 */
class DemoEventSeeder extends Seeder
{
    public function run(): void
    {
        $technique = Domain::where('name', 'Technique')->first();
        $economique = Domain::where('name', 'Économique')->first();
        $admin = User::where('role', 'admin')->first();

        $events = [
            [$technique, 'Journée portes ouvertes', now()->addWeeks(2)],
            [$technique, 'Colloque pédagogie numérique', now()->addMonths(1)],
            [$technique, 'Conseil de département', now()->subWeeks(2)],
            [$economique, 'Salon entreprises et étudiants', now()->addWeeks(3)],
            [$economique, 'Séminaire innovation', now()->addMonths(2)],
            [$economique, 'Assemblée générale du département', now()->subWeek()],
        ];

        $createdEvents = [];

        foreach ($events as [$domain, $name, $date]) {
            $event = Event::firstOrCreate(
                ['name' => $name],
                [
                    'address' => 'HENALLUX, Rue Saint-Donat 130, 5002 Namur',
                    'description' => "Évènement organisé par le département {$domain->name}.",
                    'practical_info' => 'Merci de vous présenter 15 minutes avant le début.',
                    'event_date' => $date,
                    'registration_open' => true,
                    'registration_deadline' => (clone $date)->subWeek(),
                    'created_by' => $admin?->id,
                ]
            );

            $event->domains()->syncWithoutDetaching([$domain->id]);

            $createdEvents[] = $event;
        }

        // Quelques inscriptions de démonstration pour varier les statuts de conformité.
        $registrations = [
            ['julie.dubois@henallux.be', 'Journée portes ouvertes'],
            ['julie.dubois@henallux.be', 'Colloque pédagogie numérique'],
            ['marc.lefevre@henallux.be', 'Journée portes ouvertes'],
            ['claire.simon@henallux.be', 'Salon entreprises et étudiants'],
            ['claire.simon@henallux.be', 'Séminaire innovation'],
            ['thomas.laurent@henallux.be', 'Salon entreprises et étudiants'],
        ];

        foreach ($registrations as [$email, $eventName]) {
            $user = User::where('email', $email)->first();
            $event = Event::where('name', $eventName)->first();

            if (! $user || ! $event) {
                continue;
            }

            Registration::firstOrCreate(
                ['user_id' => $user->id, 'event_id' => $event->id],
                [
                    'status' => RegistrationStatus::Active,
                    'registered_by' => RegistrationSource::Self,
                ]
            );
        }
    }
}
