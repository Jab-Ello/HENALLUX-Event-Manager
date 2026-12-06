<?php

namespace App\Http\Requests\Admin;

use App\Models\Domain;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDomainRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Domain::class);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('domains', 'name')],
            'professeur_ids' => ['nullable', 'array'],
            'professeur_ids.*' => ['integer', 'exists:users,id'],
        ];
    }
}
