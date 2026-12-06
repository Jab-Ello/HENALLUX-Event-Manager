<?php

namespace App\Models;

use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Enums\WorkloadInputType;
use App\Services\Automation\EmailTemplateService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'password',
        'must_change_password',
        'role',
        'domain_id',
        'section_id',
        'workload_input_type',
        'workload_tenths',
        'workload_events_override',
        'workload_cycle_reference_year',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'role' => UserRole::class,
            'workload_input_type' => WorkloadInputType::class,
            'workload_tenths' => 'decimal:1',
            'workload_events_override' => 'integer',
            'workload_cycle_reference_year' => 'integer',
        ];
    }

    public function domain(): BelongsTo
    {
        return $this->belongsTo(Domain::class);
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function activeRegistrations(): HasMany
    {
        return $this->registrations()->where('status', RegistrationStatus::Active);
    }

    public function createdEvents(): HasMany
    {
        return $this->hasMany(Event::class, 'created_by');
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isProfesseur(): bool
    {
        return $this->role === UserRole::Professeur;
    }

    public function scopeProfesseurs($query)
    {
        return $query->where('role', UserRole::Professeur);
    }

    public function scopeAdmins($query)
    {
        return $query->where('role', UserRole::Admin);
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    /**
     * Initiales utilisées pour l'avatar (ex : "JD" pour Julie Dubois).
     */
    public function getInitialsAttribute(): string
    {
        $first = mb_substr((string) $this->first_name, 0, 1);
        $last = mb_substr((string) $this->last_name, 0, 1);

        return mb_strtoupper($first.$last) ?: '?';
    }

    /**
     * Libellé lisible de la charge de travail encodée, ex : "7,5/10ème" ou "3 évènements/an".
     */
    public function getWorkloadLabelAttribute(): string
    {
        if ($this->workload_input_type === WorkloadInputType::Events) {
            $count = (int) $this->workload_events_override;

            return $count.' évènement'.($count > 1 ? 's' : '').'/an (saisie directe)';
        }

        if ($this->workload_input_type === WorkloadInputType::Tenths) {
            return rtrim(rtrim(number_format((float) $this->workload_tenths, 1, ',', ''), '0'), ',').'/10ème';
        }

        return '—';
    }

    /**
     * Surcharge du mail "mot de passe oublié" standard de Laravel pour utiliser
     * le template système éditable EmailTemplate::SYSTEM_KEY_PASSWORD_RESET
     * (aussi utilisé pour l'e-mail de création de compte, qui réutilise ce
     * même mécanisme de jeton sécurisé -- voir App\Services\ProfesseurService::create())
     * plutôt qu'un contenu figé en dur dans le code.
     */
    public function sendPasswordResetNotification($token): void
    {
        $resetUrl = url(route('password.reset', [
            'token' => $token,
            'email' => $this->email,
        ], false));

        app(EmailTemplateService::class)->sendPasswordReset($this, $resetUrl);
    }
}
