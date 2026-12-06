<?php

namespace App\Support\Csv;

use RuntimeException;

/**
 * Lecteur de fichiers CSV tolerant aux exports "a la francaise" d'Excel :
 * BOM UTF-8 optionnel, encodage Windows-1252 (tres frequent depuis un Excel
 * francophone sous Windows) et point-virgule comme separateur (Excel FR
 * utilise la virgule comme separateur decimal, donc le point-virgule comme
 * separateur de colonnes). Voir App\Services\ProfesseurImportService.
 */
class SimpleCsvReader
{
    /**
     * @return array<int, array<int, string|null>>
     */
    public function read(string $path): array
    {
        $raw = file_get_contents($path);

        if ($raw === false) {
            throw new RuntimeException('Impossible de lire le fichier CSV.');
        }

        if ($raw === '') {
            return [];
        }

        // BOM UTF-8, ajoute par Excel a l'export "CSV UTF-8".
        if (str_starts_with($raw, "\xEF\xBB\xBF")) {
            $raw = substr($raw, 3);
        }

        if (! mb_check_encoding($raw, 'UTF-8')) {
            $converted = @iconv('Windows-1252', 'UTF-8//TRANSLIT', $raw);

            if ($converted !== false) {
                $raw = $converted;
            }
        }

        $raw = str_replace(["\r\n", "\r"], "\n", $raw);
        $lines = array_values(array_filter(
            explode("\n", $raw),
            fn (string $line) => trim($line) !== ''
        ));

        if (empty($lines)) {
            return [];
        }

        $delimiter = $this->detectDelimiter($lines[0]);

        return array_map(
            fn (string $line) => str_getcsv($line, $delimiter),
            $lines
        );
    }

    private function detectDelimiter(string $headerLine): string
    {
        $candidates = [',', ';', "\t"];
        $best = ',';
        $bestCount = -1;

        foreach ($candidates as $candidate) {
            $count = substr_count($headerLine, $candidate);

            if ($count > $bestCount) {
                $bestCount = $count;
                $best = $candidate;
            }
        }

        return $best;
    }
}
