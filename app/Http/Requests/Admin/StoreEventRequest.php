<?php

namespace App\Http\Requests\Admin;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Event::class);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'practical_info' => ['nullable', 'string'],
            'event_date' => ['required', 'date'],
            'registration_open' => ['nullable', 'boolean'],
            'registration_deadline' => ['nullable', 'date', 'before_or_equal:event_date'],
            'max_registrations' => ['nullable', 'integer', 'min:1'],
            'domain_ids' => ['nullable', 'array'],
            'domain_ids.*' => ['integer', 'exists:domains,id'],
            'section_ids' => ['nullable', 'array'],
            'section_ids.*' => ['integer', 'exists:sections,id'],

            'time_slots' => ['nullable', 'array'],
            'time_slots.*.id' => ['nullable', 'integer'],
            'time_slots.*.label' => ['nullable', 'string', 'max:255'],
            'time_slots.*.starts_at' => ['nullable', 'date_format:H:i'],
            'time_slots.*.ends_at' => ['nullable', 'date_format:H:i', 'after:time_slots.*.starts_at'],

            'stands' => ['nullable', 'array'],
            'stands.*.id' => ['nullable', 'integer'],
            'stands.*.name' => ['nullable', 'string', 'max:255'],
            'stands.*.description' => ['nullable', 'string'],
            'stands.*.min_profs' => ['nullable', 'integer', 'min:0'],
            'stands.*.max_profs' => ['nullable', 'integer', 'min:0'],
            'stands.*.opens_at' => ['nullable', 'date'],
            'stands.*.closes_at' => ['nullable', 'date', 'after_or_equal:stands.*.opens_at'],
        ];
    }

    public function messages(): array
    {
        return [
            'time_slots.*.starts_at.date_format' => "L'heure de début doit être au format HH:MM.",
            'time_slots.*.ends_at.date_format' => "L'heure de fin doit être au format HH:MM.",
            'time_slots.*.ends_at.after' => "L'heure de fin doit être après l'heure de début.",
            'stands.*.closes_at.after_or_equal' => "L'heure de fermeture doit être après l'heure d'ouverture.",
        ];
    }

    /**
     * Verifications croisees sur les stands soumis avec l'evenement : min <=
     * max au sein d'un meme stand, et max_profs d'un stand ne depassant pas
     * le max_registrations de l'evenement lui-meme (meme contrainte que
     * StoreEventStandRequest, appliquee ici pour des stands crees en meme
     * temps que l'evenement). Fait a la main (plutot que via une regle
     * "gte:stands.*.min_profs") : cette derniere echoue des que min_profs
     * est absent pour une ligne donnee, ce qui est un cas tout a fait valide
     * ici (les deux champs sont facultatifs).
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $maxRegistrations = $this->input('max_registrations');

            foreach ($this->input('stands', []) as $index => $stand) {
                $minProfs = $stand['min_profs'] ?? null;
                $maxProfs = $stand['max_profs'] ?? null;

                if (filled($minProfs) && filled($maxProfs) && $maxProfs < $minProfs) {
                    $validator->errors()->add(
                        "stands.{$index}.max_profs",
                        'Le nombre maximum doit être supérieur ou égal au minimum.'
                    );
                }

                if (filled($maxRegistrations) && filled($maxProfs) && $maxProfs > $maxRegistrations) {
                    $validator->errors()->add(
                        "stands.{$index}.max_profs",
                        "Le nombre maximum de professeurs pour ce stand ne peut pas dépasser le nombre maximum d'inscriptions de l'évènement ({$maxRegistrations})."
                    );
                }
            }
        });
    }
}
