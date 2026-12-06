<?php

namespace App\Http\Requests\Admin;

use App\Models\Section;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Section::class);
    }

    public function rules(): array
    {
        return [
            'domain_id' => ['required', 'exists:domains,id'],
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('sections', 'name')->where('domain_id', $this->input('domain_id')),
            ],
        ];
    }
}
