<?php

namespace App\Services;

use App\Models\Backup;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Sauvegarde/restauration manuelle des donnees, declenchee depuis la page de
 * configuration du site (voir Admin\SiteSettingsController). Une sauvegarde
 * est un simple fichier JSON (toutes les tables metier, ligne par ligne) pose
 * sur le disque "local" -- pas de dependance a un outil externe (pg_dump,
 * mysqldump...) dont la disponibilite ne serait pas garantie sur l'hebergement,
 * et une approche qui fonctionne a l'identique quel
 * que soit le moteur de base de donnees (SQLite en local, PostgreSQL en
 * production -- voir config/database.php), cohérent avec la philosophie
 * "sans dependance" deja suivie pour les exports Excel (voir
 * App\Support\Xlsx\SimpleXlsxWriter).
 */
class BackupService
{
    /**
     * Tables techniques de l'infrastructure Laravel (sessions, files
     * d'attente, cache...) : jamais des donnees metier, jamais utile a
     * restaurer, et la table backups elle-meme pour ne pas s'auto-inclure.
     */
    private const EXCLUDED_TABLES = [
        'migrations',
        'sessions',
        'cache',
        'cache_locks',
        'jobs',
        'job_batches',
        'failed_jobs',
        'password_reset_tokens',
        'backups',
    ];

    private const DISK = 'local';

    private const DIRECTORY = 'backups';

    public function create(?User $user): Backup
    {
        $tables = $this->tablesToBackup();

        $dump = [];
        $rowsCount = 0;

        foreach ($tables as $table) {
            $rows = DB::table($table)->get()->map(fn ($row) => (array) $row)->all();
            $dump[$table] = $rows;
            $rowsCount += count($rows);
        }

        $payload = json_encode([
            'app' => config('app.name'),
            'generated_at' => now()->toIso8601String(),
            'tables' => $dump,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        $filename = 'sauvegarde_'.now()->format('Y-m-d_His').'.json';
        $path = self::DIRECTORY.'/'.$filename;

        Storage::disk(self::DISK)->put($path, $payload);

        return Backup::create([
            'filename' => $filename,
            'path' => $path,
            'size_bytes' => Storage::disk(self::DISK)->size($path),
            'tables_count' => $tables->count(),
            'rows_count' => $rowsCount,
            'created_by' => $user?->id,
        ]);
    }

    /**
     * @return Collection<int, Backup>
     */
    public function history(): Collection
    {
        return Backup::query()->with('creator')->latest()->get();
    }

    public function download(Backup $backup): StreamedResponse
    {
        return Storage::disk(self::DISK)->download($backup->path, $backup->filename);
    }

    public function delete(Backup $backup): void
    {
        Storage::disk(self::DISK)->delete($backup->path);
        $backup->delete();
    }

    /**
     * @return Collection<int, string>
     */
    private function tablesToBackup(): Collection
    {
        return collect(Schema::getTables())
            ->pluck('name')
            ->reject(fn (string $name) => in_array($name, self::EXCLUDED_TABLES, true))
            ->values();
    }
}
