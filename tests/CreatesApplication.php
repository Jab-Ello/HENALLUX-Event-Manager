<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use RuntimeException;

trait CreatesApplication
{
    public function createApplication(): Application
    {
        // phpunit.xml impose une base SQLite en memoire (DB_CONNECTION /
        // DB_DATABASE, force="true"), mais PHPUnit ne les ecrit que dans $_ENV
        // et putenv(), alors que Laravel lit EN PRIORITE $_SERVER -- ou se
        // trouvent les variables d'environnement du processus, par exemple
        // DB_DATABASE=/app/database/database.sqlite pose par
        // docker-compose.yml. Sans cette recopie, les tests (RefreshDatabase)
        // tourneraient sur la VRAIE base de donnees et la videraient.
        foreach (['DB_CONNECTION', 'DB_DATABASE'] as $key) {
            if (array_key_exists($key, $_ENV)) {
                $_SERVER[$key] = $_ENV[$key];
            }
        }

        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        // Garde-fou : on refuse de lancer le moindre test ailleurs que sur une
        // base SQLite en memoire (configuration mise en cache, variable
        // d'environnement inattendue...), plutot que de risquer d'effacer des
        // donnees reelles.
        $connection = config('database.default');
        $database = config("database.connections.{$connection}.database");

        if ($connection !== 'sqlite' || $database !== ':memory:') {
            throw new RuntimeException(
                "Tests interrompus : ils doivent tourner sur une base SQLite en mémoire, pas sur \"{$connection}\" ({$database}). "
                .'RefreshDatabase viderait cette base.'
            );
        }

        return $app;
    }
}
