<?php

namespace App\Services;

use App\Models\User;
use App\Support\Xlsx\SimpleXlsxWriter;

/**
 * Genere l'export Excel de la liste des professeurs (voir
 * Admin\ProfesseurController::export()) : une ligne par professeur, avec les
 * memes informations de charge que celles calculees par WorkloadService pour
 * la page /admin/professeurs (voir aussi ProfesseurController::index()).
 */
class ProfesseurExportService
{
    private const HEADER = [
        'Nom',
        'Prénom',
        'Adresse e-mail',
        'Domaine',
        'Section',
        'Charge',
        "Évènements restants à rejoindre",
        "Nombre d'évènements inscrits",
    ];

    public function __construct(
        private readonly WorkloadService $workload,
        private readonly SimpleXlsxWriter $writer,
    ) {
    }

    public function export(): string
    {
        return $this->writer->write($this->rows(), 'Professeurs');
    }

    /**
     * @return array<int, array<int, string|int|float|null>>
     */
    private function rows(): array
    {
        $rows = [self::HEADER];

        User::query()
            ->professeurs()
            ->with(['domain', 'section'])
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->each(function (User $professeur) use (&$rows) {
                $summary = $this->workload->summaryFor($professeur);

                $rows[] = [
                    $professeur->last_name,
                    $professeur->first_name,
                    $professeur->email,
                    $professeur->domain?->name,
                    $professeur->section?->name,
                    $professeur->workload_label,
                    $summary['remaining_events'],
                    $summary['events_count'],
                ];
            });

        return $rows;
    }
}
