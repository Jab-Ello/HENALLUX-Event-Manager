<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class UpdateWorkloadSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', User::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'tier_full_events' => ['required', 'integer', 'min:0', 'max:1000'],
            'tier_upper_events' => ['required', 'integer', 'min:0', 'max:1000'],
            'tier_half_events' => ['required', 'integer', 'min:0', 'max:1000'],
            'tier_biennial_events' => ['required', 'integer', 'min:0', 'max:1000'],
        ];
    }
}
