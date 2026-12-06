<?php

namespace App\Policies;

use App\Models\EventStand;
use App\Models\User;

class EventStandPolicy
{
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, EventStand $stand): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, EventStand $stand): bool
    {
        return $user->isAdmin();
    }
}
