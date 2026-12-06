<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Stand tenu par un ou plusieurs professeurs lors d'un evenement (un
 * evenement peut avoir plusieurs stands). L'eligibilite d'un professeur est
 * determinee par open_to_all, ou par correspondance avec les domaines/sections
 * tagges (l'un OU l'autre suffit).
 */
class EventStand extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'name',
        'description',
        'min_profs',
        'max_profs',
        'opens_at',
        'closes_at',
        'open_to_all',
    ];

    protected function casts(): array
    {
        return [
            'min_profs' => 'integer',
            'max_profs' => 'integer',
            'opens_at' => 'datetime',
            'closes_at' => 'datetime',
            'open_to_all' => 'boolean',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function domains(): BelongsToMany
    {
        return $this->belongsToMany(Domain::class, 'event_stand_domain');
    }

    public function sections(): BelongsToMany
    {
        return $this->belongsToMany(Section::class, 'event_stand_section');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function activeRegistrations(): HasMany
    {
        return $this->registrations()->where('status', RegistrationStatus::Active);
    }

    /**
     * Un professeur est eligible si l'acces est ouvert a tous, ou si son
     * domaine et/ou sa section correspond a l'un des tags du stand.
     */
    public function isEligible(User $user): bool
    {
        if ($this->open_to_all) {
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

    public function activeRegistrationsCount(): int
    {
        return $this->relationLoaded('activeRegistrations')
            ? $this->activeRegistrations->count()
            : $this->activeRegistrations()->count();
    }

    public function isFull(): bool
    {
        return $this->max_profs !== null && $this->activeRegistrationsCount() >= $this->max_profs;
    }

    public function remainingCapacity(): ?int
    {
        return $this->max_profs === null ? null : max(0, $this->max_profs - $this->activeRegistrationsCount());
    }

    public function isBelowMinimum(): bool
    {
        return $this->min_profs !== null && $this->activeRegistrationsCount() < $this->min_profs;
    }
}
