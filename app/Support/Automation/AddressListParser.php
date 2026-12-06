<?php

namespace App\Support\Automation;

/**
 * Decoupe un champ "adresses" (une entree par ligne, format libre "email" ou
 * "Nom <email>") en paires [ligne brute => ['email' =>, 'label' =>]]. Les
 * lignes vides sont ignorees. Partage entre la validation
 * (StoreAutomationRequest) et App\Services\Automation\AudienceResolver, pour
 * rester la seule source de verite du format accepte -- reprend telle
 * quelle la logique de l'ancien MailTemplateService::parseAddressLines().
 *
 * @return array<string, array{email: ?string, label: ?string}>
 */
class AddressListParser
{
    public static function parse(string $raw): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        $result = [];

        foreach ($lines as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            if (preg_match('/^(.*)<(.+)>$/', $line, $matches)) {
                $result[$line] = ['email' => trim($matches[2]), 'label' => trim($matches[1]) ?: null];
            } else {
                $result[$line] = ['email' => $line, 'label' => null];
            }
        }

        return $result;
    }
}
