<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;

/**
 * Point d'entree HTTP pour declencher le planificateur Laravel (templates de
 * mail automatiques planifies, voir routes/console.php) sur un hebergement
 * qui ne propose pas de tache planifiee (cron) native - typiquement le plan gratuit de
 * Render. Un service externe gratuit (ex: cron-job.org) appelle cette route
 * toutes les quelques minutes.
 *
 * Protegee par un jeton partage (SCHEDULER_TOKEN) plutot que l'authentification
 * habituelle, puisque l'appelant est un service tiers sans session utilisateur.
 * Si aucun jeton n'est configure, la route refuse systematiquement - elle ne
 * reste jamais ouverte par defaut.
 */
class SchedulerController extends Controller
{
    public function run(Request $request): Response
    {
        $configured = config('henallux.scheduler_token');
        $provided = $request->query('token', $request->header('X-Scheduler-Token'));

        if (! is_string($configured) || $configured === ''
            || ! is_string($provided) || ! hash_equals($configured, $provided)) {
            abort(403);
        }

        Artisan::call('schedule:run');

        return response(Artisan::output(), 200)->header('Content-Type', 'text/plain');
    }
}
