<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Sous-categorie optionnelle au sein d'un domaine (ex: domaine "Technique" ->
 * section "Robotique"), geree par l'admin. Un professeur peut en choisir une
 * (facultatif) lors de son inscription ou via son compte.
 */
class Section extends Model
{
    use HasFactory;

    protected $fillable = [
        'domain_id',
        'name',
        'slug',
    ];

    protected static function booted(): void
    {
        static::saving(function (Section $section) {
            if (blank($section->slug)) {
                $section->slug = Str::slug($section->name);
            }
        });
    }

    public function domain(): BelongsTo
    {
        return $this->belongsTo(Domain::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function stands(): BelongsToMany
    {
        return $this->belongsToMany(EventStand::class, 'event_stand_section');
    }
}
