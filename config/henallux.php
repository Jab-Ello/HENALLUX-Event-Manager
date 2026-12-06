<?php

// Paramètres métier propres à la plateforme (voir app/Services/WorkloadService.php).

return [

    // Domaine e-mail auquel doivent appartenir tous les comptes professeurs/admin.
    'email_domain' => env('HENALLUX_EMAIL_DOMAIN', 'henallux.be'),

    // Mois calendaire (1-12) marquant le début d'une nouvelle année académique.
    // Par défaut : septembre. Utilisé pour déterminer "l'année académique en cours"
    // et pour faire glisser les cycles bisannuels des charges < 5/10ème.
    'academic_year_start_month' => (int) env('HENALLUX_ACADEMIC_YEAR_START_MONTH', 9),

    // Le barème du nombre d'évènements requis par palier de charge de travail
    // (dixièmes) n'est PLUS ici : il est géré en base et modifiable depuis
    // l'interface admin (page "Configuration du site", section "Barème des
    // charges de travail") -- voir WorkloadSetting, WorkloadSettingsService
    // et App\Services\WorkloadService. Avoir cette valeur à la fois ici et en
    // base était justement la source d'un malentendu (deux "sources de
    // vérité" pouvant diverger, et une confusion heures/évènements) : il n'y
    // en a plus qu'une désormais.

    // Jeton partagé protégeant la route de déclenchement externe du
    // planificateur (voir routes/web.php et Http\Controllers\SchedulerController).
    // Nécessaire uniquement sur un hébergement sans cron natif (ex : Render
    // gratuit). Laissé vide, la route refuse tout appel.
    // Générez une valeur unique par déploiement (ex : `Str::random(64)` dans
    // `php artisan tinker`) - ne réutilisez jamais un exemple trouvé dans une
    // documentation.
    'scheduler_token' => env('SCHEDULER_TOKEN'),

    // Segment d'URL "secret" donnant acces a la page de connexion de
    // l'administrateur (identifiant/mot de passe classique) -- voir
    // routes/web.php. Depuis que la connexion publique (/connexion) est
    // reservee au SSO Keycloak, c'est la SEULE porte d'entree restante pour
    // se connecter avec un mot de passe (reservee au compte admin, voir
    // AdminUserSeeder). Ce chemin n'est affiche ni lie nulle part dans
    // l'application : sa confidentialite tient uniquement au fait qu'il
    // n'est pas devine. CHANGEZ imperativement la valeur d'exemple ci-dessous
    // avant une mise en production, avec quelque chose d'unique et non
    // devinable (ex : `Str::random(20)` dans `php artisan tinker`) - ne
    // reutilisez jamais un exemple trouve dans une documentation, exactement
    // comme APP_KEY ou SCHEDULER_TOKEN.
    'admin_login_path' => env('ADMIN_LOGIN_PATH', 'admin-portal'),

    // Correspondance entre les attributs renvoyes par l'assertion SAML de
    // l'IdP et les champs qu'il nous faut (e-mail, prenom, nom). Chaque champ
    // accepte PLUSIEURS noms d'attribut candidats (le premier trouve dans
    // l'assertion est utilise) car ce nom depend entierement de la
    // configuration du "mapper" cote Keycloak de l'ecole -- inconnue tant
    // que le service informatique ne l'a pas communiquee -- et differe selon
    // qu'il utilise les noms courts par defaut de Keycloak (ex: "email") ou
    // des URN SAML standard (ex: "urn:oid:0.9.2342.19200300.100.1.3"). Voir
    // Auth\KeycloakSamlController. Personnalisable via .env sans toucher au
    // code si l'ecole utilise un nom d'attribut different de ceux prevus ici.
    'saml_attributes' => [
        'email' => array_filter(explode(',', (string) env(
            'SAML2_ATTR_EMAIL',
            'email,emailaddress,urn:oid:0.9.2342.19200300.100.1.3,http://schemas.xmlsoap.org/ws/2005/05/identity/claims/emailaddress'
        ))),
        'first_name' => array_filter(explode(',', (string) env(
            'SAML2_ATTR_FIRST_NAME',
            'firstName,givenName,first_name,urn:oid:2.5.4.42,http://schemas.xmlsoap.org/ws/2005/05/identity/claims/givenname'
        ))),
        'last_name' => array_filter(explode(',', (string) env(
            'SAML2_ATTR_LAST_NAME',
            'lastName,surname,last_name,urn:oid:2.5.4.4,http://schemas.xmlsoap.org/ws/2005/05/identity/claims/surname'
        ))),
    ],
];
