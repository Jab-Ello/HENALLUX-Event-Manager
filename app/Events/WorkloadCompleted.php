<?php

namespace App\Events;

use App\Models\Registration;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Un professeur vient de passer a une charge completee pour sa
 * periode en cours, a l'occasion d'une inscription precise -- voir
 * App\Services\RegistrationService::afterRegister() (transition, pas simple
 * constat : un professeur deja conforme qui s'inscrit a un evenement
 * supplementaire ne redeclenche pas l'evenement).
 *
 * ShouldDispatchAfterCommit : diffuse seulement une fois l'inscription
 * validee en base, pour la meme raison que RegistrationCreated.
 */
class WorkloadCompleted implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public readonly Registration $registration)
    {
    }
}
