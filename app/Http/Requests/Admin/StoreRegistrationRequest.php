<?php

namespace App\Http\Requests\Admin;

use App\Models\Registration;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Inscription manuelle d'un professeur par l'administrateur (une ou plusieurs
 * tranches horaires, ou "toute la journée" via full_day, et un stand
 * facultatif). La validation "metier" fine (creneaux/stand appartenant bien a
 * l'evenement, eligibilite, capacite) reste dans RegistrationService, qui
 * leve une ValidationException traitee comme n'importe quelle erreur de
 * formulaire.
 */
class StoreRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Registration::class);
    }

    public function rules(): array
    {
        return [
            'time_slot_ids' => ['nullable', 'array'],
            'time_slot_ids.*' => ['integer'],
            'full_day' => ['nullable', 'boolean'],
            'event_stand_id' => ['nullable', 'integer'],
        ];
    }
}
