<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Enums\WorkloadInputType;
use App\Models\Domain;
use App\Models\User;
use App\Support\Csv\SimpleCsvReader;
use App\Support\Xlsx\SimpleXlsxReader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Import en masse de comptes professeurs depuis un fichier Excel (colonnes
 * Nom / Prénom / Domaine / Charge en dixième). Réutilise ProfesseurService
 * pour la création effective de chaque compte (voir
 * ProfesseurService::create()) : chaque personne importée se connecte
 * ensuite avec son compte de l'école (SSO), aucun mot de passe local
 * n'est à définir ni à communiquer.
 */
class ProfesseurImportService
{
    /**
     * Alias de noms de colonnes acceptés dans l'en-tête du fichier (comparés
     * après normalisation : minuscule, sans accents, espaces réduits).
     */
    private const HEADER_ALIASES = [
        'last_name' => ['nom', 'nom de famille'],
        'first_name' => ['prenom', 'prenoms'],
        'domain' => ['domaine', 'domaine/departement', 'departement'],
        'workload' => ['charge', 'charge (dixieme)', 'charge dixieme', 'charge en dixieme', 'charge/10', 'dixieme'],
    ];

    public function __construct(private readonly ProfesseurService $professeurs)
    {
    }

    /**
     * @return array{created: array<int, User>, errors: array<int, array{line:int, reason:string}>, domainsCreated: array<int, string>}
     */
    public function import(UploadedFile $file): array
    {
        $extension = mb_strtolower((string) $file->getClientOriginalExtension());

        $rows = match ($extension) {
            'xlsx' => (new SimpleXlsxReader())->read($file->getRealPath()),
            'csv', 'txt' => (new SimpleCsvReader())->read($file->getRealPath()),
            default => throw new RuntimeException("Format de fichier non supporté : \".{$extension}\". Utilisez un fichier .xlsx ou .csv."),
        };

        if (empty($rows)) {
            throw new RuntimeException('Le fichier est vide.');
        }

        $rows = $this->splitCrammedColumnsIfNeeded($rows);

        $header = array_map(fn ($value) => $this->normalize((string) ($value ?? '')), array_shift($rows));
        $columns = $this->mapColumns($header);

        $created = [];
        $errors = [];
        $domainsCreated = [];
        $usedEmails = [];

        foreach ($rows as $index => $row) {
            $lineNumber = $index + 2; // +1 pour l'en-tête, +1 car l'index commence à 0

            if ($this->isEmptyRow($row)) {
                continue;
            }

            try {
                $lastName = trim((string) ($row[$columns['last_name']] ?? ''));
                $firstName = trim((string) ($row[$columns['first_name']] ?? ''));
                $domainName = trim((string) ($row[$columns['domain']] ?? ''));
                $workloadRaw = (string) ($row[$columns['workload']] ?? '');

                if ($lastName === '' || $firstName === '') {
                    throw new RuntimeException('Nom ou prénom manquant.');
                }

                if ($domainName === '') {
                    throw new RuntimeException('Domaine manquant.');
                }

                $tenths = $this->parseWorkload($workloadRaw);
                $domain = $this->findOrCreateDomain($domainName, $domainsCreated);
                $email = $this->generateEmail($firstName, $lastName, $usedEmails);
                $usedEmails[] = $email;

                $created[] = $this->professeurs->create([
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $email,
                    'role' => UserRole::Professeur->value,
                    'domain_id' => $domain->id,
                    'workload_input_type' => WorkloadInputType::Tenths->value,
                    'workload_tenths' => $tenths,
                    'workload_events_override' => null,
                    'workload_cycle_reference_year' => null,
                ]);
            } catch (Throwable $e) {
                $errors[] = ['line' => $lineNumber, 'reason' => $e->getMessage()];
            }
        }

        return [
            'created' => $created,
            'errors' => $errors,
            'domainsCreated' => $domainsCreated,
        ];
    }

    /**
     * Filet de sécurité pour l'erreur la plus fréquente lors d'un import :
     * l'en-tête (et donc les données) a été collé dans une seule colonne du
     * tableur, avec les noms de colonnes séparés par ";" ou "," au lieu
     * d'être réellement répartis sur plusieurs colonnes/cellules. Si la
     * première ligne ne contient qu'une seule valeur non vide et que celle-ci
     * ressemble à une ligne délimitée, on redécoupe alors toutes les lignes.
     *
     * @param array<int, array<int, string|null>> $rows
     * @return array<int, array<int, string|null>>
     */
    private function splitCrammedColumnsIfNeeded(array $rows): array
    {
        $headerRow = $rows[0] ?? [];
        $nonEmpty = array_filter($headerRow, fn ($value) => trim((string) ($value ?? '')) !== '');

        if (count($nonEmpty) !== 1) {
            return $rows;
        }

        $onlyValue = (string) reset($nonEmpty);
        $delimiter = null;

        foreach ([';', ',', "\t", '|'] as $candidate) {
            if (substr_count($onlyValue, $candidate) >= 1) {
                $delimiter = $candidate;

                break;
            }
        }

        if ($delimiter === null) {
            return $rows;
        }

        return array_map(function (array $row) use ($delimiter) {
            $value = (string) ($row[array_key_first($row)] ?? '');

            return str_getcsv($value, $delimiter);
        }, $rows);
    }

    /**
     * @param array<int, string> $header
     * @return array<string, int>
     */
    private function mapColumns(array $header): array
    {
        $columns = [];
        $missing = [];

        foreach (self::HEADER_ALIASES as $field => $aliases) {
            $found = null;

            foreach ($header as $index => $value) {
                if (in_array($value, $aliases, true)) {
                    $found = $index;

                    break;
                }
            }

            if ($found === null) {
                $missing[] = $aliases[0];
            } else {
                $columns[$field] = $found;
            }
        }

        if (! empty($missing)) {
            $detected = array_filter($header, fn (string $value) => $value !== '');
            $detectedLabel = empty($detected) ? '(aucun en-tête détecté)' : implode(', ', $detected);

            throw new RuntimeException(
                "Colonne(s) introuvable(s) dans l'en-tête : ".implode(', ', $missing).'. '.
                "En-têtes détectés sur la première ligne du fichier : {$detectedLabel}."
            );
        }

        return $columns;
    }

    /**
     * Normalise un intitulé de colonne pour la comparaison : minuscules,
     * accents retirés, espaces (dont insécables) réduits, ":" final ignoré.
     */
    private function normalize(string $value): string
    {
        $value = str_replace("\xC2\xA0", ' ', $value);
        $value = trim(mb_strtolower(Str::ascii($value)));
        $value = preg_replace('/\s+/', ' ', $value) ?? $value;

        return rtrim($value, ':');
    }

    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) ($value ?? '')) !== '') {
                return false;
            }
        }

        return true;
    }

    private function parseWorkload(string $raw): float
    {
        $normalized = str_replace(',', '.', trim($raw));

        if ($normalized === '' || ! is_numeric($normalized)) {
            throw new RuntimeException("Charge invalide : \"{$raw}\".");
        }

        $value = (float) $normalized;

        if ($value < 0 || $value > 10) {
            throw new RuntimeException("Charge hors limites (0 à 10) : \"{$raw}\".");
        }

        return $value;
    }

    /**
     * @param array<int, string> $domainsCreated
     */
    private function findOrCreateDomain(string $name, array &$domainsCreated): Domain
    {
        $domain = Domain::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first();

        if ($domain) {
            return $domain;
        }

        $domain = Domain::create(['name' => $name]);
        $domainsCreated[] = $name;

        return $domain;
    }

    /**
     * @param array<int, string> $usedEmails
     */
    private function generateEmail(string $firstName, string $lastName, array $usedEmails): string
    {
        $slug = fn (string $value): string => (string) Str::of($value)
            ->ascii()
            ->lower()
            ->replace(' ', '-')
            ->replaceMatches('/[^a-z0-9\-]/', '');

        $base = $slug($firstName).'.'.$slug($lastName);
        $domain = config('henallux.email_domain');
        $candidate = "{$base}@{$domain}";
        $suffix = 2;

        while (in_array($candidate, $usedEmails, true) || User::query()->where('email', $candidate)->exists()) {
            $candidate = "{$base}{$suffix}@{$domain}";
            $suffix++;
        }

        return $candidate;
    }
}
