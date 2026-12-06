<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Reglages generaux du site stockes en base (une seule ligne, voir
 * SiteSetting) plutot que dans le fichier .env, afin qu'un administrateur
 * puisse renommer l'application (titre de l'onglet, en-tete, pied des
 * mails...) depuis l'interface, sans redeploiement -- meme principe que
 * MailSettingsService pour la configuration SMTP.
 */
class SiteSettingsService
{
    public function current(): ?SiteSetting
    {
        return SiteSetting::query()->first();
    }

    public function update(array $data): SiteSetting
    {
        $settings = $this->current() ?? new SiteSetting();

        $settings->fill([
            'site_name' => filled($data['site_name'] ?? null) ? $data['site_name'] : null,
        ]);

        $settings->save();

        $this->applyToRuntimeConfig();

        return $settings->fresh();
    }

    /**
     * Bascule config('app.name') (normalement lu depuis .env au demarrage)
     * vers le nom stocke en base, s'il est renseigne. Appelee au boot de
     * l'application (voir AppServiceProvider) et juste apres un
     * enregistrement, pour que le changement prenne effet immediatement.
     * Tout le reste de l'application (titre, en-tete, pied des mails...) lit
     * deja config('app.name') : aucun autre fichier n'a besoin de connaitre
     * ce reglage.
     */
    public function applyToRuntimeConfig(): void
    {
        try {
            if (! Schema::hasTable('site_settings')) {
                return;
            }

            $settings = $this->current();

            if (! $settings || blank($settings->site_name)) {
                return;
            }

            config(['app.name' => $settings->site_name]);
        } catch (Throwable $e) {
            // Base de donnees indisponible (ex: avant la toute premiere
            // migration) : on conserve APP_NAME tel que defini dans .env.
        }
    }
}
