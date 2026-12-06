<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Enums\WorkloadInputType;
use App\Models\Domain;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => Str::slug(fake()->unique()->firstName().'.'.fake()->lastName()).'@henallux.be',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'remember_token' => Str::random(10),
            'role' => UserRole::Professeur,
            'domain_id' => Domain::query()->inRandomOrder()->value('id'),
            'workload_input_type' => WorkloadInputType::Tenths,
            'workload_tenths' => fake()->randomElement([10, 8, 7.5, 5, 3, 2]),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn () => [
            'role' => UserRole::Admin,
            'domain_id' => null,
            'workload_input_type' => null,
            'workload_tenths' => null,
            'workload_events_override' => null,
        ]);
    }

    /**
     * Simule un compte encore sur son mot de passe par défaut (voir
     * AdminUserSeeder et App\Http\Middleware\EnsureUserHasChangedDefaultPassword).
     */
    public function mustChangePassword(): static
    {
        return $this->state(fn () => ['must_change_password' => true]);
    }
}
