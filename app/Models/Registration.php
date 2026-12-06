<?php

namespace App\Models;

use App\Enums\RegistrationSource;
use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Inscription d'UN professeur a UN evenement (une seule par couple
 * professeur/evenement). Si l'evenement propose des tranches horaires,
 * l'inscription porte sur une ou plusieurs d'entre elles (voir timeSlots()),
 * chacune comptant pour 1 evenement dans la charge du professeur -- voir
 * countedEvents().
 */
class Registration extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'event_id',
        'event_stand_id',
        'status',
        'registered_by',
        'cancelled_by_user_id',
        'cancelled_at',
        'attendance_count',
        'attendance_notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => RegistrationStatus::class,
            'registered_by' => RegistrationSource::class,
            'cancelled_at' => 'datetime',
            'attendance_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function stand(): BelongsTo
    {
        return $this->belongsTo(EventStand::class, 'event_stand_id');
    }

    /**
     * Tranches horaires choisies (aucune si l'evenement n'en propose pas).
     */
    public function timeSlots(): BelongsToMany
    {
        return $this->belongsToMany(EventTimeSlot::class, 'registration_time_slot')
            ->withTimestamps()
            ->orderBy('event_time_slots.starts_at');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by_user_id');
    }

    public function isActive(): bool
    {
        return $this->status === RegistrationStatus::Active;
    }

    public function hasAttendance(): bool
    {
        return $this->attendance_count !== null;
    }

    /**
     * Nombre de tranches horaires de l'inscription. Reutilise la relation ou
     * le compte (withCount('timeSlots')) deja charges, pour eviter une
     * requete par ligne dans les listes.
     */
    public function timeSlotsCount(): int
    {
        if ($this->relationLoaded('timeSlots')) {
            return $this->timeSlots->count();
        }

        if (array_key_exists('time_slots_count', $this->attributes)) {
            return (int) $this->attributes['time_slots_count'];
        }

        return $this->timeSlots()->count();
    }

    /**
     * Regle de decompte de la charge : une inscription sans tranche horaire
     * compte pour 1 evenement ; avec des tranches horaires, CHAQUE tranche
     * compte pour 1 evenement (ex: inscrit aux 3 creneaux d'une journee = 3).
     */
    public function countedEvents(): int
    {
        return max(1, $this->timeSlotsCount());
    }
}
