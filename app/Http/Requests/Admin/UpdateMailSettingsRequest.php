<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMailSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', User::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        // Un champ optionnel laisse vide dans le formulaire arrive comme
        // chaine vide (pas null) : on normalise pour que "nullable" fonctionne.
        $this->merge([
            'smtp_username' => $this->smtp_username === '' ? null : $this->smtp_username,
            'smtp_password' => $this->smtp_password === '' ? null : $this->smtp_password,
            'smtp_encryption' => $this->smtp_encryption === '' ? null : $this->smtp_encryption,
        ]);
    }

    public function rules(): array
    {
        return [
            'smtp_host' => ['required', 'string', 'max:255'],
            'smtp_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'smtp_username' => ['nullable', 'string', 'max:255'],
            'smtp_password' => ['nullable', 'string', 'max:255'],
            'smtp_encryption' => ['nullable', Rule::in(['tls', 'ssl'])],
            'from_address' => ['required', 'email', 'max:255'],
            'from_name' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'smtp_host.required' => 'Veuillez indiquer le serveur SMTP (ex: smtp.office365.com).',
            'smtp_port.required' => 'Veuillez indiquer le port SMTP (souvent 587 ou 465).',
        ];
    }
}
