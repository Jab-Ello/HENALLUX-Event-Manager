<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Un professeur ne peut consulter que les evenements ouverts a tous ou
     * cibles sur son domaine et/ou sa section. Un administrateur peut tout
     * consulter.
     */
    public function view(User $user, Event $event): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $event->isEligible($user);
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Event $event): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Event $event): bool
    {
        return $user->isAdmin();
    }

    /**
     * S'inscrire soi-meme : reserve aux professeurs, sur un evenement auquel
     * ils sont eligibles (ouvert a tous, ou domaine/section correspondant).
     */
    public function register(User $user, Event $event): bool
    {
        return $user->isProfesseur() && $event->isEligible($user);
    }
}
