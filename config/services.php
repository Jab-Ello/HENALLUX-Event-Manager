<?php

return [

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // La connexion SSO Keycloak (SAML2) n'a pas sa configuration ici : voir
    // config/saml2.php (paquet rootinc/laravel-saml2-middleware) et
    // config/henallux.php ("saml_attributes") -- Auth\KeycloakSamlController.

];
