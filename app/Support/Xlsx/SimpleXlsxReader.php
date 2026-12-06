<?php

namespace App\Support\Xlsx;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Lecteur minimaliste de fichiers .xlsx, sans dependance externe.
 *
 * Un .xlsx est une archive zip contenant du XML (format OOXML). Ce lecteur se
 * limite volontairement a la premiere feuille et aux valeurs textuelles ou
 * numeriques simples (pas de formules, pas de cellules fusionnees) : c'est
 * largement suffisant pour un import tabulaire de type "une ligne = un
 * professeur" (voir App\Services\ProfesseurImportService). Pour un besoin
 * plus riche, preferer une bibliotheque dediee (ex: phpoffice/phpspreadsheet).
 */
class SimpleXlsxReader
{
    /**
     * @return array<int, array<int, string|null>> Tableau de lignes, chaque
     *         ligne etant un tableau de valeurs indexees a partir de 0 (les
     *         colonnes vides intermediaires sont conservees pour garder
     *         l'alignement avec l'en-tete).
     */
    public function read(string $path): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException("L'extension PHP \"zip\" est requise pour importer un fichier Excel.");
        }

        $zip = new ZipArchive();

        if ($zip->open($path) !== true) {
            throw new RuntimeException('Impossible de lire le fichier : ce n\'est pas un fichier Excel (.xlsx) valide.');
        }

        $sharedStrings = $this->readSharedStrings($zip);
        $sheetPath = $this->resolveFirstSheetPath($zip);
        $sheetXml = $sheetPath !== null ? $zip->getFromName($sheetPath) : false;
        $zip->close();

        if ($sheetXml === false) {
            throw new RuntimeException("Le fichier ne contient aucune feuille exploitable.");
        }

        $xml = new SimpleXMLElement($sheetXml);
        $rows = [];

        if (! isset($xml->sheetData->row)) {
            return [];
        }

        foreach ($xml->sheetData->row as $rowXml) {
            $rowIndex = max(0, (int) $rowXml['r'] - 1);
            $cells = [];
            $cursor = 0;

            foreach ($rowXml->c as $cellXml) {
                $ref = (string) $cellXml['r'];
                // La reference de cellule ("r") est parfois absente sur des
                // fichiers generes par certains tableurs (LibreOffice, Google
                // Sheets...) quand les cellules se suivent sans trou : on
                // retombe alors sur un simple compteur de colonnes.
                $colIndex = $ref !== '' ? $this->columnIndexFromRef($ref) : $cursor;
                $cells[$colIndex] = $this->cellValue($cellXml, $sharedStrings);
                $cursor = $colIndex + 1;
            }

            if (empty($cells)) {
                continue;
            }

            $maxCol = max(array_keys($cells));
            $line = [];

            for ($i = 0; $i <= $maxCol; $i++) {
                $line[$i] = $cells[$i] ?? null;
            }

            $rows[$rowIndex] = $line;
        }

        ksort($rows);

        return array_values($rows);
    }

    /**
     * Determine le chemin, dans l'archive, du fichier XML de la premiere
     * feuille. Le nom physique du fichier (sheet1.xml, sheet2.xml...) ne
     * correspond pas forcement a l'ordre des onglets : il faut en principe
     * passer par xl/workbook.xml (ordre des onglets) puis
     * xl/_rels/workbook.xml.rels (correspondance id -> fichier). On prend un
     * raccourci fiable quand il n'y a qu'une seule feuille dans le classeur
     * (cas le plus frequent pour un export d'import), et on ne fait la
     * resolution complete que s'il y en a plusieurs.
     */
    private function resolveFirstSheetPath(ZipArchive $zip): ?string
    {
        $worksheetEntries = [];

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);

            if ($name !== false && preg_match('#^xl/worksheets/[^/]+\.xml$#i', $name)) {
                $worksheetEntries[] = $name;
            }
        }

        if (count($worksheetEntries) === 1) {
            return $worksheetEntries[0];
        }

        if (empty($worksheetEntries)) {
            return null;
        }

        $resolved = $this->resolveFirstSheetPathFromWorkbook($zip);

        if ($resolved !== null && in_array($resolved, $worksheetEntries, true)) {
            return $resolved;
        }

        // Repli : trie naturel (sheet2 apres sheet1, ...) plutot qu'un tri
        // alphabetique brut qui placerait sheet10 avant sheet2.
        natsort($worksheetEntries);

        return reset($worksheetEntries) ?: null;
    }

    private function resolveFirstSheetPathFromWorkbook(ZipArchive $zip): ?string
    {
        $workbookXml = $zip->getFromName('xl/workbook.xml');
        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if ($workbookXml === false || $relsXml === false) {
            return null;
        }

        if (! preg_match('/<sheets\b.*?<\/sheets>/is', $workbookXml, $sheetsBlock)) {
            return null;
        }

        if (! preg_match('/<sheet\b[^>]*\/>/i', $sheetsBlock[0], $firstSheetTag)) {
            return null;
        }

        if (! preg_match('/r:id="([^"]+)"/i', $firstSheetTag[0], $ridMatch)) {
            return null;
        }

        $rid = $ridMatch[1];

        if (! preg_match('/<Relationship\b[^>]*Id="'.preg_quote($rid, '/').'"[^>]*\/>/i', $relsXml, $relTag)
            && ! preg_match('/<Relationship\b[^>]*\/>/i', $relsXml, $relTag)) {
            return null;
        }

        if (! preg_match('/Target="([^"]+)"/i', $relTag[0], $targetMatch)) {
            return null;
        }

        $target = $targetMatch[1];

        return str_starts_with($target, '/') ? ltrim($target, '/') : 'xl/'.$target;
    }

    /**
     * @return array<int, string>
     */
    private function readSharedStrings(ZipArchive $zip): array
    {
        $xmlContent = $zip->getFromName('xl/sharedStrings.xml');

        if ($xmlContent === false) {
            return [];
        }

        $xml = new SimpleXMLElement($xmlContent);
        $strings = [];

        foreach ($xml->si as $si) {
            if (isset($si->t)) {
                $strings[] = (string) $si->t;

                continue;
            }

            // Texte "enrichi" reparti sur plusieurs runs <r><t>...</t></r>.
            $text = '';
            foreach ($si->r as $run) {
                $text .= (string) $run->t;
            }
            $strings[] = $text;
        }

        return $strings;
    }

    private function cellValue(SimpleXMLElement $cellXml, array $sharedStrings): ?string
    {
        if (! isset($cellXml->v) && ! isset($cellXml->is)) {
            return null;
        }

        $type = (string) $cellXml['t'];

        if ($type === 'inlineStr') {
            return isset($cellXml->is->t) ? (string) $cellXml->is->t : null;
        }

        $value = (string) $cellXml->v;

        if ($type === 's') {
            return $sharedStrings[(int) $value] ?? null;
        }

        return $value;
    }

    /**
     * Convertit une reference de cellule ("B3") en index de colonne base 0.
     */
    private function columnIndexFromRef(string $ref): int
    {
        preg_match('/^([A-Z]+)/', strtoupper($ref), $matches);
        $letters = $matches[1] ?? 'A';

        $index = 0;
        foreach (str_split($letters) as $char) {
            $index = $index * 26 + (ord($char) - ord('A') + 1);
        }

        return $index - 1;
    }
}
