<?php

namespace App\Support\Xlsx;

use RuntimeException;
use ZipArchive;

/**
 * Generateur minimaliste de fichiers .xlsx, sans dependance externe (meme
 * philosophie que SimpleXlsxReader, dans le sens inverse) : une seule feuille,
 * pas de mise en forme au-dela d'un en-tete en gras, pas de formules. Amplement
 * suffisant pour un export tabulaire (ex: liste des professeurs, voir
 * App\Services\ProfesseurExportService). Pour un besoin plus riche, preferer
 * une bibliotheque dediee (ex: phpoffice/phpspreadsheet).
 */
class SimpleXlsxWriter
{
    /**
     * @param  array<int, array<int, string|int|float|null>>  $rows  Tableau de
     *         lignes (chaque ligne = tableau de valeurs). La premiere ligne est
     *         traitee comme un en-tete et affichee en gras.
     * @return string Contenu binaire du fichier .xlsx.
     */
    public function write(array $rows, string $sheetName = 'Feuille1'): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException("L'extension PHP \"zip\" est requise pour générer un fichier Excel.");
        }

        $tmpPath = tempnam(sys_get_temp_dir(), 'xlsx_');

        if ($tmpPath === false) {
            throw new RuntimeException('Impossible de créer un fichier temporaire pour générer le classeur Excel.');
        }

        $zip = new ZipArchive();

        if ($zip->open($tmpPath, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Impossible de créer le fichier Excel.');
        }

        $zip->addEmptyDir('_rels');
        $zip->addEmptyDir('xl');
        $zip->addEmptyDir('xl/_rels');
        $zip->addEmptyDir('xl/worksheets');

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->packageRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml($sheetName));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml());
        $zip->addFromString('xl/styles.xml', $this->stylesXml());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->sheetXml($rows));

        $zip->close();

        $contents = file_get_contents($tmpPath);
        unlink($tmpPath);

        if ($contents === false) {
            throw new RuntimeException('Impossible de lire le fichier Excel généré.');
        }

        return $contents;
    }

    private function contentTypesXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
    <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
    <Default Extension="xml" ContentType="application/xml"/>
    <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
    <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
    <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
</Types>
XML;
    }

    private function packageRelsXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>
XML;
    }

    private function workbookXml(string $sheetName): string
    {
        $name = $this->escape($sheetName);

        return <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
    <sheets>
        <sheet name="{$name}" sheetId="1" r:id="rId1"/>
    </sheets>
</workbook>
XML;
    }

    private function workbookRelsXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
    <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>
XML;
    }

    /**
     * Deux styles : 0 = normal, 1 = gras (utilise pour la ligne d'en-tete).
     */
    private function stylesXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
    <fonts count="2">
        <font><sz val="11"/><name val="Calibri"/></font>
        <font><b/><sz val="11"/><name val="Calibri"/></font>
    </fonts>
    <fills count="1"><fill><patternFill patternType="none"/></fill></fills>
    <borders count="1"><border/></borders>
    <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
    <cellXfs count="2">
        <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
        <xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>
    </cellXfs>
</styleSheet>
XML;
    }

    /**
     * @param  array<int, array<int, string|int|float|null>>  $rows
     */
    private function sheetXml(array $rows): string
    {
        $xmlRows = '';

        foreach (array_values($rows) as $rowIndex => $row) {
            $rowNumber = $rowIndex + 1;
            $isHeader = $rowIndex === 0;
            $cells = '';

            foreach (array_values($row) as $colIndex => $value) {
                $cells .= $this->cellXml($rowNumber, $colIndex, $value, $isHeader);
            }

            $xmlRows .= "<row r=\"{$rowNumber}\">{$cells}</row>";
        }

        return <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
    <sheetData>{$xmlRows}</sheetData>
</worksheet>
XML;
    }

    private function cellXml(int $rowNumber, int $colIndex, string|int|float|null $value, bool $isHeader): string
    {
        $ref = $this->columnLetter($colIndex).$rowNumber;
        $style = $isHeader ? ' s="1"' : '';

        if ($value === null || $value === '') {
            return "<c r=\"{$ref}\"{$style}/>";
        }

        if (is_int($value) || is_float($value)) {
            return "<c r=\"{$ref}\"{$style}><v>{$value}</v></c>";
        }

        $escaped = $this->escape((string) $value);

        return "<c r=\"{$ref}\" t=\"inlineStr\"{$style}><is><t xml:space=\"preserve\">{$escaped}</t></is></c>";
    }

    private function columnLetter(int $index): string
    {
        $letter = '';
        $index++;

        while ($index > 0) {
            $remainder = ($index - 1) % 26;
            $letter = chr(65 + $remainder).$letter;
            $index = intdiv($index - 1, 26);
        }

        return $letter;
    }

    private function escape(string $value): string
    {
        // Retire les caracteres de controle invalides en XML 1.0 (hors tabulation
        // / retour a la ligne) avant d'echapper les caracteres reserves.
        $sanitized = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $value) ?? $value;

        return htmlspecialchars($sanitized, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
