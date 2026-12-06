<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Auto-édition du profil par l'utilisateur connecté (nom/prénom et,
 * optionnellement, mot de passe). L'email, le rôle, le domaine et la charge
 * de travail restent gérés exclusivement par un administrateur.
 */
class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Toujours autorisé : on ne modifie jamais que son propre compte.
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required_with' => 'Veuillez indiquer votre mot de passe actuel pour le modifier.',
            'current_password.current_password' => 'Le mot de passe actuel est incorrect.',
            'password.confirmed' => 'La confirmation du nouveau mot de passe ne correspond pas.',
        ];
    }
}
