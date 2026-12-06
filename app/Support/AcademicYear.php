<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Petite aide autour de la notion d'"annee academique" utilisee pour calculer
 * les periodes de charge de travail. Une annee academique est identifiee par
 * l'annee civile de son debut (ex: 2025 pour l'annee academique 2025-2026).
 *
 * Le mois de bascule est configurable via henallux.academic_year_start_month
 * (septembre par defaut, hypothese usuelle pour un etablissement belge).
 */
class AcademicYear
{
    public static function forDate(?Carbon $date = null): int
    {
        $date = $date ?? Carbon::now();
        $startMonth = (int) config('henallux.academic_year_start_month', 9);

        return $date->month >= $startMonth ? $date->year : $date->year - 1;
    }

    public static function current(): int
    {
        return self::forDate(Carbon::now());
    }

    public static function label(int $startYear): string
    {
        return sprintf('%d-%d', $startYear, $startYear + 1);
    }

    /**
     * Bornes [debut, fin) d'une annee academique donnee.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function bounds(int $startYear): array
    {
        $startMonth = (int) config('henallux.academic_year_start_month', 9);

        $start = Carbon::create($startYear, $startMonth, 1)->startOfDay();
        $end = (clone $start)->addYear();

        return [$start, $end];
    }
}
