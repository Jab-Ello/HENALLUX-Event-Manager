<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Affectation d'un professeur a un stand depuis la fiche d'un evenement
 * (bouton "+" de la carte "Stands"). Les regles "metier" (professeur deja
 * inscrit a l'evenement, eligibilite, capacite du stand) restent dans
 * RegistrationService::assignStand().
 */
class AssignStandProfesseurRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('stand'));
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.required' => 'Choisissez un professeur.',
            'user_id.integer' => 'Choisissez un professeur.',
            'user_id.exists' => 'Ce professeur est introuvable.',
        ];
    }
}
