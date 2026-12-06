<?php

namespace App\Events;

use App\Models\Event;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Un nouvel evenement vient d'etre cree -- voir App\Services\EventService::create().
 */
class EventCreated
{
    use Dispatchable;

    public function __construct(public readonly Event $event)
    {
    }
}
