<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Configuration SMTP geree depuis l'interface admin (voir
 * Admin\SiteSettingsController, page "Configuration du site" -- anciennement
 * une page dediee Admin\MailSettingsController, deplacee ici) plutot que le
 * fichier .env, pour permettre
 * de brancher le serveur mail officiel de l'ecole sans redeployer
 * l'application. Une seule ligne existe jamais (singleton).
 */
class MailSetting extends Model
{
    protected $fillable = [
        'smtp_host',
        'smtp_port',
        'smtp_username',
        'smtp_password',
        'smtp_encryption',
        'from_address',
        'from_name',
    ];

    protected function casts(): array
    {
        return [
            'smtp_port' => 'integer',
            // Chiffre en base (via APP_KEY) : jamais stocke ni affiche en clair.
            'smtp_password' => 'encrypted',
        ];
    }

    /**
     * Le minimum necessaire pour tenter un envoi (l'authentification SMTP
     * elle-meme - username/password/encryption - reste optionnelle, certains
     * relais internes n'en ont pas besoin).
     */
    public function isComplete(): bool
    {
        return filled($this->smtp_host) && filled($this->smtp_port)
            && filled($this->from_address) && filled($this->from_name);
    }
}
