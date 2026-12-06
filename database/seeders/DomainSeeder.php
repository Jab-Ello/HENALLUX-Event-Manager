<?php

namespace Database\Seeders;

use App\Models\Domain;
use Illuminate\Database\Seeder;

class DomainSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Technique', 'Économique'] as $name) {
            Domain::firstOrCreate(['name' => $name]);
        }
    }
}
