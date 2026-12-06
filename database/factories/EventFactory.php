<?php

namespace Database\Factories;

use App\Models\Domain;
use App\Models\Event;
use App\Models\Section;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 *
 * Par defaut, l'evenement ne cible aucun domaine ni section (donc ouvert a
 * tous - voir Event::isEligible()). Utiliser forDomain()/forSection() pour un
 * evenement cible sur un test d'eligibilite.
 */
class EventFactory extends Factory
{
    protected $model = Event::class;

    public function definition(): array
    {
        return [
            'name' => fake()->sentence(4),
            'address' => fake()->address(),
            'description' => fake()->paragraph(),
            'practical_info' => fake()->sentence(),
            'event_date' => fake()->dateTimeBetween('now', '+6 months'),
            'registration_open' => true,
            'registration_deadline' => fake()->dateTimeBetween('now', '+3 months'),
        ];
    }

    public function forDomain(Domain $domain): static
    {
        return $this->afterCreating(fn (Event $event) => $event->domains()->syncWithoutDetaching([$domain->id]));
    }

    public function forSection(Section $section): static
    {
        return $this->afterCreating(fn (Event $event) => $event->sections()->syncWithoutDetaching([$section->id]));
    }
}
