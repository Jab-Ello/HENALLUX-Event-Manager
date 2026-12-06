<?php

namespace App\Services;

use App\Mail\TestMail;
use App\Models\MailSetting;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Configuration SMTP stockee en base (une seule ligne, voir MailSetting)
 * plutot que dans le fichier .env, afin qu'un administrateur puisse brancher
 * le serveur mail de l'ecole (ou tout autre serveur SMTP) depuis
 * l'interface, sans acces au serveur d'hebergement.
 */
class MailSettingsService
{
    public function current(): ?MailSetting
    {
        return MailSetting::query()->first();
    }

    public function update(array $data): MailSetting
    {
        $settings = $this->current() ?? new MailSetting();

        $settings->fill([
            'smtp_host' => $data['smtp_host'],
            'smtp_port' => $data['smtp_port'],
            'smtp_username' => $data['smtp_username'] ?? null,
            'smtp_encryption' => $data['smtp_encryption'] ?? null,
            'from_address' => $data['from_address'],
            'from_name' => $data['from_name'],
        ]);

        // Le mot de passe n'est jamais pre-rempli dans le formulaire (il est
        // chiffre en base) : on ne l'ecrase que si un nouveau a ete saisi.
        if (! empty($data['smtp_password'])) {
            $settings->smtp_password = $data['smtp_password'];
        }

        $settings->save();

        $this->applyToRuntimeConfig();

        return $settings->fresh();
    }

    /**
     * Bascule la configuration mail de l'application (normalement lue depuis
     * .env au demarrage) vers les reglages stockes en base, s'ils sont
     * complets. Appelee au boot de l'application (voir AppServiceProvider)
     * et juste avant un envoi de test, pour que le reglage prenne effet
     * immediatement sans redemarrer le serveur.
     */
    public function applyToRuntimeConfig(): void
    {
        try {
            if (! Schema::hasTable('mail_settings')) {
                return;
            }

            $settings = $this->current();

            if (! $settings || ! $settings->isComplete()) {
                return;
            }

            config([
                'mail.default' => 'smtp',
                'mail.mailers.smtp.host' => $settings->smtp_host,
                'mail.mailers.smtp.port' => $settings->smtp_port,
                'mail.mailers.smtp.username' => $settings->smtp_username,
                'mail.mailers.smtp.password' => $settings->smtp_password,
                'mail.mailers.smtp.encryption' => $settings->smtp_encryption,
                'mail.from.address' => $settings->from_address,
                'mail.from.name' => $settings->from_name,
            ]);
        } catch (Throwable $e) {
            // Base de donnees indisponible (ex: avant la toute premiere
            // migration) : on conserve la configuration .env par defaut
            // (driver "log") plutot que de faire planter le boot.
        }
    }

    /**
     * @throws Throwable si l'envoi echoue (identifiants incorrects, serveur
     * injoignable...) - remontee telle quelle au controleur pour affichage.
     */
    public function sendTest(string $toEmail): void
    {
        $this->applyToRuntimeConfig();

        Mail::to($toEmail)->send(new TestMail());
    }
}
