<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Un évènement peut cibler plusieurs domaines, plusieurs sections, ou aucun
 * des deux - dans ce dernier cas il est ouvert à tous les professeurs (voir
 * isEligible()). La colonne domain_id historique n'est plus utilisée.
 */
class Event extends Model
{
    /** @use HasFactory<\Database\Factories\EventFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'address',
        'description',
        'practical_info',
        'event_date',
        'registration_open',
        'registration_deadline',
        'max_registrations',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'datetime',
            'registration_deadline' => 'datetime',
            'registration_open' => 'boolean',
            'max_registrations' => 'integer',
        ];
    }

    public function domains(): BelongsToMany
    {
        return $this->belongsToMany(Domain::class, 'event_domain');
    }

    public function sections(): BelongsToMany
    {
        return $this->belongsToMany(Section::class, 'event_section');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function stands(): HasMany
    {
        return $this->hasMany(EventStand::class)->orderBy('name');
    }

    public function hasStands(): bool
    {
        return $this->relationLoaded('stands') ? $this->stands->isNotEmpty() : $this->stands()->exists();
    }

    public function timeSlots(): HasMany
    {
        return $this->hasMany(EventTimeSlot::class)->orderBy('starts_at');
    }

    public function hasTimeSlots(): bool
    {
        return $this->relationLoaded('timeSlots') ? $this->timeSlots->isNotEmpty() : $this->timeSlots()->exists();
    }

    public function hasDomainTags(): bool
    {
        return $this->relationLoaded('domains') ? $this->domains->isNotEmpty() : $this->domains()->exists();
    }

    public function hasSectionTags(): bool
    {
        return $this->relationLoaded('sections') ? $this->sections->isNotEmpty() : $this->sections()->exists();
    }

    /**
     * Un évènement sans domaine ni section taggué est ouvert à tous les
     * professeurs. Sinon, il faut que le domaine et/ou la section du
     * professeur corresponde à l'un des tags (l'un ou l'autre suffit).
     */
    public function isEligible(User $user): bool
    {
        if (! $this->hasDomainTags() && ! $this->hasSectionTags()) {
            return true;
        }

        if ($user->domain_id !== null && $this->matchesDomain($user->domain_id)) {
            return true;
        }

        if ($user->section_id !== null && $this->matchesSection($user->section_id)) {
            return true;
        }

        return false;
    }

    private function matchesDomain(int $domainId): bool
    {
        return $this->relationLoaded('domains')
            ? $this->domains->contains('id', $domainId)
            : $this->domains()->where('domains.id', $domainId)->exists();
    }

    private function matchesSection(int $sectionId): bool
    {
        return $this->relationLoaded('sections')
            ? $this->sections->contains('id', $sectionId)
            : $this->sections()->where('sections.id', $sectionId)->exists();
    }

    public function activeRegistrations(): HasMany
    {
        return $this->registrations()->where('status', RegistrationStatus::Active);
    }

    public function activeRegistrationsCount(): int
    {
        if ($this->relationLoaded('activeRegistrations')) {
            return $this->activeRegistrations->count();
        }

        // La liste des évènements charge ce compte via withCount() plutôt que
        // la relation complète (voir EventController::sortedEvents()) : on le
        // réutilise s'il est déjà présent pour éviter une requête par ligne.
        if (array_key_exists('active_registrations_count', $this->attributes)) {
            return (int) $this->attributes['active_registrations_count'];
        }

        return $this->activeRegistrations()->count();
    }

    /**
     * Vrai si l'évènement a atteint son nombre maximum d'inscriptions actives
     * (voir max_registrations, facultatif - null = illimité). Sert au tag
     * rouge "Complet" affiché sur la liste et la fiche de l'évènement.
     */
    public function isFull(): bool
    {
        return $this->max_registrations !== null && $this->activeRegistrationsCount() >= $this->max_registrations;
    }

    public function remainingRegistrations(): ?int
    {
        return $this->max_registrations === null ? null : max(0, $this->max_registrations - $this->activeRegistrationsCount());
    }

    /**
     * Les inscriptions sont réellement ouvertes si l'admin les a activées, que
     * la date limite (si définie) n'est pas dépassée ET que l'évènement n'a
     * pas encore commencé : sans date limite, un professeur pouvait sinon
     * s'inscrire après coup à un évènement passé, et le voir compté dans sa
     * charge. L'administrateur peut toujours inscrire quelqu'un manuellement.
     */
    public function registrationsCurrentlyOpen(): bool
    {
        if (! $this->registration_open) {
            return false;
        }

        if ($this->registration_deadline !== null && Carbon::now()->greaterThan($this->registration_deadline)) {
            return false;
        }

        if ($this->isPast()) {
            return false;
        }

        return true;
    }

    public function isPast(): bool
    {
        return $this->event_date->isPast();
    }
}
