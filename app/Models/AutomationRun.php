<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Trace une execution d'automatisation -- historique affiche a l'admin et,
 * surtout, garde-fou anti-doublon (voir la contrainte unique
 * (automation_id, subject_type, subject_id) et
 * App\Services\Automation\AutomationEngine::alreadyRan()).
 */
class AutomationRun extends Model
{
    public const STATUS_SENT = 'sent';
    public const STATUS_PARTIAL = 'partial';
    public const STATUS_FAILED = 'failed';
    public const STATUS_SKIPPED = 'skipped';

    protected $fillable = [
        'automation_id',
        'subject_type',
        'subject_id',
        'status',
        'recipients_count',
        'error',
        'triggered_by',
        'run_at',
    ];

    protected function casts(): array
    {
        return [
            'run_at' => 'datetime',
        ];
    }

    public function automation(): BelongsTo
    {
        return $this->belongsTo(Automation::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function triggeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'triggered_by');
    }
}
