<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Metadonnees d'une sauvegarde de donnees declenchee depuis la page de
 * configuration du site (voir App\Services\BackupService). Le contenu
 * lui-meme est un fichier JSON pose sur le disque "local" (storage/app/...),
 * jamais en base : cette table ne sert qu'a l'historique et au telechargement.
 */
class Backup extends Model
{
    protected $fillable = [
        'filename',
        'path',
        'size_bytes',
        'tables_count',
        'rows_count',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'tables_count' => 'integer',
            'rows_count' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
