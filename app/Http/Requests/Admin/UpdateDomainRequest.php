<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDomainRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('domaine'));
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('domains', 'name')->ignore($this->route('domaine'))],
            'professeur_ids' => ['nullable', 'array'],
            'professeur_ids.*' => ['integer', 'exists:users,id'],
        ];
    }
}
