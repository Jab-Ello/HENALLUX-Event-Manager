<?php

namespace App\Http\Requests\Professeur;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Auto-inscription d'un professeur à un évènement : choix d'une ou plusieurs
 * tranches horaires (ou de "toute la journée" via full_day) si l'évènement en
 * propose, et d'un stand facultatif (voir RegistrationService::registerSelf,
 * qui vérifie le domaine, l'ouverture des inscriptions, l'appartenance des
 * créneaux à l'évènement, l'éligibilité et la capacité).
 */
class StoreRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('register', $this->route('evenement'));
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
