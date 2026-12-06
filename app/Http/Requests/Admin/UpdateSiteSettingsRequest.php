<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSiteSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', User::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        // Laisse vide, on retombe sur config('app.name') (APP_NAME) -- voir
        // SiteSettingsService::update().
        $this->merge([
            'site_name' => $this->site_name === '' ? null : $this->site_name,
        ]);
    }

    public function rules(): array
    {
        return [
            'site_name' => ['nullable', 'string', 'max:100'],
        ];
    }
}
