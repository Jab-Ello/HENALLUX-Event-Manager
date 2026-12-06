<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('section'));
    }

    public function rules(): array
    {
        return [
            'domain_id' => ['required', 'exists:domains,id'],
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('sections', 'name')->where('domain_id', $this->input('domain_id'))->ignore($this->route('section')),
            ],
        ];
    }
}
