<?php

namespace App\Events;

use App\Models\Registration;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Une inscription vient d'etre annulee par un administrateur -- voir
 * App\Services\RegistrationService::cancel().
 */
class RegistrationCancelled
{
    use Dispatchable;

    public function __construct(public readonly Registration $registration)
    {
    }
}
