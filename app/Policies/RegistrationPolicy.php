<?php

namespace App\Policies;

use App\Models\Registration;
use App\Models\User;

class RegistrationPolicy
{
    /**
     * Desinscrire un professeur : reserve a l'administrateur (voir specifications).
     */
    public function cancel(User $user, Registration $registration): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Renseigner la frequentation constatee : reserve au professeur titulaire
     * de l'inscription, sur sa propre participation.
     */
    public function recordAttendance(User $user, Registration $registration): bool
    {
        return $user->id === $registration->user_id;
    }
}
