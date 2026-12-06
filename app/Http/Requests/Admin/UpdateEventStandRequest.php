<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateEventStandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('stand'));
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'min_profs' => ['nullable', 'integer', 'min:0'],
            'max_profs' => ['nullable', 'integer', 'min:0', 'gte:min_profs'],
            'opens_at' => ['nullable', 'date'],
            'closes_at' => ['nullable', 'date', 'after_or_equal:opens_at'],
            'open_to_all' => ['nullable', 'boolean'],
            'domain_ids' => ['nullable', 'array'],
            'domain_ids.*' => ['integer', 'exists:domains,id'],
            'section_ids' => ['nullable', 'array'],
            'section_ids.*' => ['integer', 'exists:sections,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'max_profs.gte' => 'Le nombre maximum doit être supérieur ou égal au minimum.',
            'closes_at.after_or_equal' => "L'heure de fermeture doit être après l'heure d'ouverture.",
        ];
    }

    /**
     * Meme contrainte qu'a la creation (voir StoreEventStandRequest) : le
     * max_profs de ce stand ne peut jamais depasser le max_registrations de
     * l'evenement parent.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $maxProfs = $this->input('max_profs');
            $event = $this->route('evenement');

            if (blank($maxProfs) || ! $event || $event->max_registrations === null) {
                return;
            }

            if ($maxProfs > $event->max_registrations) {
                $validator->errors()->add(
                    'max_profs',
                    "Le nombre maximum de professeurs pour ce stand ne peut pas dépasser le nombre maximum d'inscriptions de l'évènement ({$event->max_registrations})."
                );
            }
        });
    }
}
