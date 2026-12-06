<?php

use App\Console\Commands\RunTimeBasedAutomations;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Verifie chaque minute si des automatisations a declencheur temporel
// ("un evenement approche/vient de passer de tant") sont arrivees a
// echeance. Les declencheurs "bloc" (inscription, desinscription, charge
// completee, evenement cree) ne passent pas par ce planificateur : ils sont
// emis immediatement au moment de l'action (voir
// App\Listeners\Automation\HandleAutomationEvents).
Schedule::command(RunTimeBasedAutomations::class)->everyMinute()->withoutOverlapping();

// Les envois d'automatisation (voir App\Jobs\SendAutomationEmailJob) passent
// par la queue "database" deja configuree (voir config/queue.php), pour
// beneficier des retries/erreurs geres par Laravel plutot que d'un envoi
// synchrone en pleine requete. L'hebergement de production (Render, plan
// gratuit) n'a pas de worker de queue permanent : on vide donc la queue a
// chaque passage du planificateur deja sollicite regulierement, plutot que
// d'exiger un processus supplementaire toujours actif.
Schedule::command('queue:work --queue=default --stop-when-empty --max-time=50 --tries=3')
    ->everyMinute()
    ->withoutOverlapping();
