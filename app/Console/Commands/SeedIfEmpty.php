<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Console\Command;

/**
 * Crée uniquement le compte admin initial si la base est totalement vide
 * (aucun utilisateur) - PAS les domaines/professeurs/évènements de
 * démonstration (voir DatabaseSeeder, réservé à l'installation locale de
 * développement). Utilisé au démarrage du conteneur en production (voir
 * scripts/00-laravel-deploy.sh), où le conteneur peut redémarrer à tout
 * moment (réveil après mise en veille sur un hébergement gratuit) : on ne
 * veut initialiser qu'à la toute première installation, jamais re-créer un
 * compte qu'un admin aurait volontairement supprimé par la suite.
 */
class SeedIfEmpty extends Command
{
    protected $signature = 'henallux:seed-if-empty';

    protected $description = "Crée le compte admin initial seulement si la base est vide (pas de données de démo)";

    public function handle(): int
    {
        if (User::query()->exists()) {
            $this->info('Base déjà initialisée : rien à faire.');

            return self::SUCCESS;
        }

        $this->info('Base vide détectée : création du compte admin initial...');
        $this->call('db:seed', ['--class' => AdminUserSeeder::class, '--force' => true]);

        return self::SUCCESS;
    }
}
