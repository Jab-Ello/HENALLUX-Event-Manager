<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Complement de "profil metier" apres une premiere connexion SSO Keycloak
 * (voir Auth\KeycloakSsoController) : uniquement domaine/section/charge --
 * l'identite (nom, prenom, e-mail) vient deja de Keycloak, pas de ce
 * formulaire (voir _form.blade.php : ces champs sont affiches en lecture
 * seule, jamais soumis).
 */
class CompleteSsoProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        // La veritable autorisation est la presence d'une identite Keycloak
        // deja verifiee en session : verifiee par le controleur lui-meme
        // (Auth\KeycloakSsoController::storeProfile()), qui redirige avant
        // meme de valider ce formulaire si elle manque.
        return true;
    }

    public function rules(): array
    {
        return [
            'domain_id' => ['required', 'exists:domains,id'],
            'section_id' => ['nullable', 'integer', 'exists:sections,id'],
            'workload_tenths' => ['required', 'numeric', 'min:0', 'max:10'],
        ];
    }

    public function messages(): array
    {
        return [
            'domain_id.required' => 'Veuillez choisir votre domaine.',
            'workload_tenths.required' => 'Veuillez indiquer votre charge en dixièmes.',
        ];
    }
}
