<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        // Mot de passe par défaut documenté publiquement (README.md) :
        // must_change_password force ce compte à en
        // choisir un nouveau dès la première connexion (voir
        // App\Http\Middleware\EnsureUserHasChangedDefaultPassword), plutôt
        // que de compter uniquement sur la documentation pour rappeler de
        // le changer "immédiatement".
        User::firstOrCreate(
            ['email' => 'admin@henallux.be'],
            [
                'first_name' => 'Admin',
                'last_name' => 'HENALLUX',
                'password' => Hash::make('password'),
                'must_change_password' => true,
                'email_verified_at' => now(),
                'role' => UserRole::Admin,
            ]
        );
    }
}
