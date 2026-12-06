<?php

namespace App\Http\Requests\Admin;

use App\Models\EventStand;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreEventStandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', EventStand::class);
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
     * Le nombre maximum de professeurs pour CE stand ne peut jamais depasser
     * le nombre maximum d'inscriptions de l'evenement (max_registrations,
     * facultatif - voir App\Models\Event::isFull() et
     * App\Http\Requests\Admin\UpdateEventRequest, qui applique la contrainte
     * symetrique).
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
