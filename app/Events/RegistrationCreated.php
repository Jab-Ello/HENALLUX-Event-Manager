<?php

namespace App\Events;

use App\Models\Registration;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Une inscription (nouvelle ou reactivee) vient d'etre enregistree -- voir
 * App\Services\RegistrationService::register(). Remplace l'ancien appel
 * direct a MailTemplateService::fireEventTrigger() : RegistrationService ne
 * connait plus rien du systeme de mail, il se contente de notifier qu'une
 * inscription a eu lieu (voir App\Listeners\Automation\HandleAutomationEvents).
 *
 * ShouldDispatchAfterCommit : emis dans la transaction de l'inscription, il
 * n'est reellement diffuse qu'une fois celle-ci validee. Les automatisations
 * (mails...) tournent donc hors de la transaction : une erreur de leur part
 * ne peut plus annuler l'inscription (sous PostgreSQL, une seule requete en
 * echec suffit a invalider toute la transaction en cours).
 */
class RegistrationCreated implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public readonly Registration $registration)
    {
    }
}
