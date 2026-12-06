<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Bareme des charges de travail, en NOMBRE D'ÉVÈNEMENTS requis par palier
 * (voir Admin\SiteSettingsController, section "Bareme des charges de
 * travail" de la page Configuration du site), gere depuis l'interface plutot
 * qu'en dur dans le code -- meme principe que SiteSetting/MailSetting. Une
 * seule ligne existe jamais (singleton), creee par la migration (voir
 * redesign_workload_settings_to_event_counts).
 */
class WorkloadSetting extends Model
{
    protected $fillable = [
        'tier_full_events',
        'tier_upper_events',
        'tier_half_events',
        'tier_biennial_events',
    ];

    protected function casts(): array
    {
        return [
            'tier_full_events' => 'integer',
            'tier_upper_events' => 'integer',
            'tier_half_events' => 'integer',
            'tier_biennial_events' => 'integer',
        ];
    }
}
