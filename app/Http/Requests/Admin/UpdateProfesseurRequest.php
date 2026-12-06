<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Enums\WorkloadInputType;
use App\Rules\HenalluxEmail;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfesseurRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('professeur'));
    }

    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', new HenalluxEmail, Rule::unique('users', 'email')->ignore($this->route('professeur'))],
            'role' => ['required', Rule::enum(UserRole::class)],
            'domain_id' => ['required_if:role,'.UserRole::Professeur->value, 'nullable', 'exists:domains,id'],
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'workload_input_type' => ['required_if:role,'.UserRole::Professeur->value, 'nullable', Rule::enum(WorkloadInputType::class)],
            'workload_tenths' => ['required_if:workload_input_type,'.WorkloadInputType::Tenths->value, 'nullable', 'numeric', 'min:0', 'max:10'],
            'workload_events_override' => ['required_if:workload_input_type,'.WorkloadInputType::Events->value, 'nullable', 'integer', 'min:0', 'max:100'],
            'workload_cycle_reference_year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
        ];
    }

    public function messages(): array
    {
        return [
            'domain_id.required_if' => 'Le domaine est obligatoire pour un professeur.',
            'workload_input_type.required_if' => 'La charge de travail est obligatoire pour un professeur.',
            'workload_tenths.required_if' => 'Veuillez indiquer la charge en dixièmes.',
            'workload_events_override.required_if' => "Veuillez indiquer le nombre d'évènements requis.",
        ];
    }
}
