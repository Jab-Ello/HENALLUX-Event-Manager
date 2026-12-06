<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Tranche horaire au sein d'un évènement (ex: 10h-14h ou 16h-18h). Un
 * professeur peut s'inscrire à une ou plusieurs tranches d'un même évènement
 * (ou à toutes, "toute la journée") : chaque tranche compte pour 1 évènement
 * dans sa charge (voir Registration::countedEvents() et
 * App\Services\WorkloadService).
 */
class EventTimeSlot extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'label',
        'starts_at',
        'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function registrations(): BelongsToMany
    {
        return $this->belongsToMany(Registration::class, 'registration_time_slot')->withTimestamps();
    }

    public function activeRegistrations(): BelongsToMany
    {
        return $this->registrations()->where('registrations.status', RegistrationStatus::Active);
    }

    /**
     * Libellé lisible complet, ex: "Matinée (10:00 - 14:00)" ou "10:00 - 14:00".
     */
    public function getDisplayLabelAttribute(): string
    {
        $range = $this->starts_at->format('H:i').' - '.$this->ends_at->format('H:i');

        return $this->label ? "{$this->label} ({$range})" : $range;
    }
}
