<?php

namespace App\Http\Requests\Professeur;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Saisie facultative, par le professeur inscrit, du nombre de personnes
 * rencontrees sur son stand/creneau (utilisee pour la page de statistiques).
 */
class UpdateAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('recordAttendance', $this->route('inscription'));
    }

    public function rules(): array
    {
        return [
            'attendance_count' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'attendance_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
