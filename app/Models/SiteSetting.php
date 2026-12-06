<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Reglages generaux du site (voir Admin\SiteSettingsController), geres
 * depuis l'interface plutot que le fichier .env. Une seule ligne existe
 * jamais (singleton), meme principe que MailSetting.
 */
class SiteSetting extends Model
{
    protected $fillable = [
        'site_name',
    ];
}
