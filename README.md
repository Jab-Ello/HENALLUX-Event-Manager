# HENALLUX Event — Gestion des évènements

Application Laravel permettant de gérer les évènements organisés par l'école
et de suivre si chaque professeur participe à un NOMBRE D'ÉVÈNEMENTS
proportionnel à sa charge de travail (peu importe la durée de chaque
évènement : un évènement sans tranche horaire compte pour "1", et chaque
tranche horaire choisie compte pour "1" — voir "Inscriptions" plus bas).

## Démarrage rapide (Windows, avec Docker)

**Seul prérequis : [Docker Desktop](https://www.docker.com/products/docker-desktop/).**
PHP, Composer et les extensions tournent dans un conteneur : rien d'autre
n'est installé sur le PC, et désinstaller Docker Desktop suffit à tout
retirer.

- **Démarrer** : double-cliquez sur `demarrer.bat` (lance Docker Desktop si
  besoin, construit l'image la première fois, applique les migrations, puis
  ouvre `http://localhost:8000/connexion`). L'application tourne en
  arrière-plan : la fenêtre peut être fermée.
- **Arrêter** : double-cliquez sur `arreter.bat`.

Équivalent en ligne de commande : `docker compose up -d --build` /
`docker compose down`. Les fichiers concernés :

- `docker-compose.yml` : service `app` (serveur web, port 8000) et service
  `scheduler` (mails automatiques planifiés, `schedule:work`).
- `docker/dev/Dockerfile` : image PHP 8.2 + extensions `zip` (import/export
  Excel) et OPcache + Composer.

Le code du projet est **monté** dans le conteneur (pas copié) : toute
modification est visible immédiatement. La base reste le fichier
`database/database.sqlite` de ce dossier. `docker-compose.yml` force
`DB_CONNECTION=sqlite` et `APP_URL=http://localhost:8000`, prioritaires sur
`.env` : un `.env` qui pointe vers la base de production n'est donc jamais
utilisé en local. Pour lancer une commande artisan :
`docker compose exec app php artisan <commande>`.

> Le `Dockerfile` à la racine du projet est distinct : il sert au
> **déploiement en production** (Nginx + PHP-FPM), pas au développement local.

## Fonctionnalités

- **Comptes** : la connexion publique se fait exclusivement avec le **compte
  de l'école** via Keycloak (SSO, réservé aux adresses `@henallux.be` — voir
  "Connexion SSO Keycloak" plus bas). À la première connexion d'une adresse
  encore inconnue, la personne complète son profil (nom, prénom, domaine,
  charge de travail — fournis par Keycloak ou saisis, jamais de mot de
  passe) ; un compte peut aussi être créé à l'avance par un administrateur
  (formulaire unitaire ou **import en masse depuis un fichier Excel/CSV** —
  colonnes nom/prénom/domaine/charge, e-mails en `prenom.nom@henallux.be`),
  auquel cas la personne se connecte directement via le SSO. Un compte
  administrateur (identifiant/mot de passe classique) reste accessible via
  une route dédiée, non publique — voir `config/henallux.php`
  (`admin_login_path`) et `.env.example` (`ADMIN_LOGIN_PATH`).
- **Domaines** : l'admin gère la liste des domaines et peut, depuis la fiche
  d'un domaine, réaffecter directement les professeurs qui en font partie. Un
  professeur ne voit que les évènements de son propre domaine.
- **Évènements** : nom, adresse, description, infos pratiques, domaine cible,
  date, ouverture/fermeture des inscriptions et date limite d'inscription
  visible des professeurs, tranches horaires facultatives (ex : Matinée
  9h-12h, Après-midi 14h-17h). La liste peut être triée par nom, domaine,
  date ou nombre d'inscrits.
- **Inscriptions** : un professeur s'inscrit lui-même (tant que les
  inscriptions sont ouvertes et le délai non dépassé). **Seul l'admin peut
  désinscrire quelqu'un** — il n'existe donc aucun bouton de désinscription
  côté professeur. Décompte de la charge :
  - évènement **sans tranche horaire** → l'inscription compte pour **1** ;
  - évènement **avec tranches horaires** → le professeur en choisit une ou
    plusieurs, et **chaque tranche compte pour 1** (inscrit aux 3 tranches
    d'une journée = 3 évènements) ;
  - s'il reste **plus d'une tranche** disponible, un bouton **"S'inscrire à
    toute la journée"** l'inscrit à toutes les tranches restantes.

  Une seule inscription existe par professeur et par évènement : déjà
  inscrit, le professeur peut encore y **ajouter** des tranches, mais pas en
  retirer. L'admin peut inscrire un professeur à une ou plusieurs tranches
  (ou toute la journée), et retirer une seule tranche d'une inscription (×
  sur la tranche ; retirer la dernière revient à désinscrire). Supprimer une
  tranche de l'évènement la retire des inscriptions concernées.
- **Profil** : chaque utilisateur peut modifier son nom/prénom depuis "Mon
  profil" ; seul un administrateur y change aussi son mot de passe (les
  professeurs se connectant exclusivement via le SSO n'en ont pas). L'e-mail,
  le rôle, le domaine et la charge restent gérés par un administrateur.
- **Charge de travail** : barème, exprimé en NOMBRE D'ÉVÈNEMENTS requis,
  **modifiable depuis l'interface** (Configuration du site → "Barème des
  charges de travail" — voir `WorkloadSetting`), plus éditable dans un fichier
  de code. Valeurs par défaut :
  - 10/10ème → 4 évènements/an
  - Entre 5/10ème et 10/10ème → 3 évènements/an
  - 5/10ème → 2 évènements/an
  - Moins de 5/10ème → 1 évènement **tous les 2 ans** (cycle bisannuel glissant)
  - L'admin peut aussi saisir directement un nombre d'évènements requis plutôt
    qu'un dixième.
- **Tableau de bord de conformité** (admin) : qui a rempli sa charge, qui doit
  encore s'inscrire, qui ne s'est inscrit à aucun évènement — filtrable par
  domaine et par statut.
- **Gestion des mails** (espace admin dédié) :
  - **Gabarits de mail personnalisés** : contenu libre (sujet + corps, avec
    jetons remplacés automatiquement — `{{PRENOM}}`, `{{NOM}}`,
    `{{EVENEMENT}}`, `{{DATE}}`...), envoyé à tous les professeurs inscrits, à
    ceux d'un évènement précis, à une sélection de professeurs ou à des
    adresses libres. Deux modes : **manuel** (public choisi à chaque envoi) ou
    **automatique**, avec un déclencheur au choix — date/heure précise,
    récurrence, délai avant un évènement, ou un "bloc" lié à une action d'un
    professeur (inscription, désinscription, charge complétée). Les
    déclencheurs planifiés sont vérifiés chaque minute par une tâche
    (`mails:send-scheduled-templates`) ; les déclencheurs "bloc" partent
    immédiatement au moment de l'action. Un bouton "Tester" envoie le rendu
    final à une adresse de son choix avant tout envoi réel.
  - **Configuration SMTP** : renseignez le serveur mail réel de l'école
    (hôte, port, identifiants, expéditeur) directement depuis l'interface,
    avec un envoi de test — pas besoin de modifier `.env` ni de redémarrer le
    serveur. Tant qu'aucune configuration n'est enregistrée, les e-mails sont
    simplement écrits dans `storage/logs/laravel.log` (mode `log`).

## Architecture

Le code applicatif est organisé pour qu'un développeur puisse comprendre
rapidement "qui fait quoi" :

```
app/
  Enums/            Valeurs métier typées (rôle, statut d'inscription, ...)
  Models/           Eloquent : structure des données et relations uniquement
  Services/         Toute la logique métier (WorkloadService, RegistrationService, ...)
  Http/
    Controllers/    Fins : valident (via Form Request), appellent un Service, redirigent
      Admin/        Contrôleurs réservés à l'administrateur
      Professeur/   Contrôleurs réservés aux professeurs
      Auth/         Connexion SSO Keycloak / connexion admin / mot de passe oublié
    Requests/       Règles de validation par action (une classe = un formulaire)
    Middleware/     Vérification du rôle (admin / professeur)
  Policies/         Qui a le droit de faire quoi sur un modèle donné
  Mail/             Gabarits d'e-mails (gabarits personnalisés, création de compte)
  Console/Commands/ Commandes artisan (envoi planifié des gabarits de mail)
  Rules/            Règles de validation réutilisables (ex: e-mail @henallux.be)
  Support/          Petites classes utilitaires (calcul académique, lecture Excel/CSV)
```

**Règle appliquée partout** : un contrôleur ne contient jamais de logique
métier. Il valide (Form Request), délègue à un Service, puis redirige vers une
vue. Toute la logique "intéressante" (calcul du nombre d'évènements requis,
cycle bisannuel, règles d'inscription/désinscription, calcul des dates
d'envoi des rappels, import Excel/CSV...) vit dans `app/Services/` et est
isolée du
framework HTTP — elle est donc facile à tester et à faire évoluer sans
toucher aux contrôleurs.

Aucune base de données ORM alternative (repository pattern) n'a été ajoutée :
avec Eloquent + une couche Service, la logique reste largement plus lisible
qu'avec une couche d'abstraction supplémentaire pour ce périmètre.

### Hypothèses prises

- **Année académique** : supposée démarrer en septembre (configurable via
  `HENALLUX_ACADEMIC_YEAR_START_MONTH` dans `.env`).
- **Cycle bisannuel** (< 5/10ème) : modélisé comme une fenêtre glissante de 2
  années académiques consécutives (1 évènement à rejoindre sur les deux),
  plutôt que "0 évènement une année, 1 l'autre". Le point de départ du cycle
  est réglable par professeur (`workload_cycle_reference_year`).
- **Évènements comptabilisés** : chaque évènement compte pour "1", quelle que
  soit sa durée réelle — pas de notion d'heures ni de durée sur un évènement.
  Exception : un évènement découpé en tranches horaires compte pour "1" par
  tranche choisie (voir `Registration::countedEvents()`). Une inscription dont
  toutes les tranches ont été supprimées de l'évènement compte encore pour 1.
  Le stand, la fréquentation et les mails automatiques restent liés à
  l'inscription (donc à la personne), pas à chaque tranche.
- **Suppression de compte** : supprime aussi les inscriptions de la personne
  (contrainte `cascadeOnDelete`), pas de désactivation "douce".
- **Pas de build front-end (Vite/Tailwind)** : l'interface utilise une seule
  feuille de style simple (`public/css/app.css`), sans étape de compilation,
  pour que l'application tourne avec le strict minimum.

## Installation (nouvelle machine de développement)

Prérequis : PHP ≥ 8.2 avec l'extension `sqlite3`/`pdo_sqlite`, Composer.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

L'application est alors disponible sur http://localhost:8000. La page
`/connexion` publique n'accepte que la connexion SSO Keycloak (voir ci-dessous) :
le compte admin de démonstration `admin@henallux.be` / `password` (à changer
immédiatement) se connecte via la route admin "secrète"
(`http://localhost:8000/{ADMIN_LOGIN_PATH}` — voir `.env` pour la valeur,
`admin-portal` par défaut en local). Quelques professeurs/évènements
d'exemple sont aussi créés.

### Connexion SSO Keycloak (SAML2, paquet rootinc)

Le bouton "Se connecter avec le compte de l'école" (voir
`Auth\KeycloakSsoController`) est la SEULE façon de se connecter pour un
professeur (voir "Fonctionnalités" plus haut). L'école expose son Keycloak en
**SAML2** et utilise le paquet
[`rootinc/laravel-saml2-middleware`](https://packagist.org/packages/rootinc/laravel-saml2-middleware)
(v0.3.0), qui s'appuie sur `onelogin/php-saml`.

> **Ce paquet est abandonné et son dépôt GitHub n'existe plus** : `composer
> require rootinc/laravel-saml2-middleware` échoue (erreur 404 au
> téléchargement). Sa copie, récupérée depuis une installation existante, est
> donc **embarquée dans le projet** (`packages/rootinc/laravel-saml2-middleware/`)
> et déclarée comme dépôt Composer local (`repositories` dans `composer.json`) :
> `composer install` suffit, rien à télécharger depuis GitHub. Ne pas la
> supprimer. Le paquet n'étant plus maintenu, aucun correctif de sécurité
> n'est à attendre de lui ; c'est pourquoi la logique sensible (domaine
> autorisé, connexion, journalisation des erreurs) est dans **notre** code,
> `Auth\KeycloakSamlController`, qui étend sa classe `Saml2` (le paquet seul
> se contente de rediriger vers `/` sans connecter personne).

**1. Identité de Keycloak (dans `.env`, voir `.env.example`).**

- `SAML2_IDP_ENTITYID`, `SAML2_IDP_SSO`, `SAML2_IDP_SLO` : URLs du realm de
  l'école (déjà renseignées dans `.env.example`).
- `SAML2_IDP_x509` : **certificat x509 du realm, à demander au service
  informatique** (sur une seule ligne, sans les lignes `BEGIN/END
  CERTIFICATE` ; disponible dans les métadonnées SAML du realm,
  `{keycloak}/realms/{realm}/protocol/saml/descriptor`). C'est lui qui permet
  de vérifier la signature des réponses : tant qu'il est vide, le bouton de
  connexion affiche « pas encore configurée ». Alternative :
  `SAML2_IDP_CERT_FINGERPRINT`.
- `SAML2_STRICT=true` (à laisser tel quel : sinon destination, expiration et
  audience de l'assertion ne sont plus vérifiées) et `SAML2_PROXY_VARS=false`
  (`true` seulement derrière un reverse proxy qui termine le HTTPS).

**2. Déclarer cette application côté Keycloak** (client SAML). En production
(`APP_URL=https://events.henallux.be`) :

| Réglage Keycloak | Valeur |
|---|---|
| Client ID / Entity ID du SP | `https://events.henallux.be/saml2/metadata` |
| URL de retour (ACS, liaison POST) | `https://events.henallux.be/login/saml2callback` |
| URL de retour de déconnexion (SLO) | `https://events.henallux.be/logout/saml2callback` |
| Format du NameID | `persistent` (défaut) |

Ces valeurs se déduisent de `APP_URL` ; elles peuvent être forcées avec
`SAML2_SP_ENTITY_ID`, `SAML2_SP_SSO`, `SAML2_SP_SLO` (voir `.env.example`).
Les métadonnées du SP sont publiées sur `{APP_URL}/saml2/metadata`.

**3. Attributs transmis.** Le client Keycloak doit renvoyer au minimum l'e-mail
(idéalement aussi prénom et nom). L'application cherche chaque champ sous
plusieurs noms d'attribut courants (voir `config/henallux.php` →
`saml_attributes` : `email`, `firstName`, `lastName`, URN SAML standard...). Si
le « mapper » du realm utilise d'autres noms, renseignez `SAML2_ATTR_EMAIL` /
`SAML2_ATTR_FIRST_NAME` / `SAML2_ATTR_LAST_NAME` dans `.env`. Si l'e-mail est
introuvable, la connexion est refusée et les **noms** d'attributs reçus sont
écrits dans `storage/logs` (`saml2.email_not_found`) pour corriger le mapping.

**Fonctionnement.** Bouton → `/connexion/keycloak` (ou `/login/saml2`) →
Keycloak → `POST /login/saml2callback` : la signature est vérifiée, puis
`KeycloakSamlController::signIn()` applique les règles : adresse en
`@henallux.be` uniquement, compte existant → connexion directe, sinon page
« compléter mon profil » avant création du compte. Les erreurs SAML ne sont
jamais affichées à l'écran (message neutre + détail dans `storage/logs`,
`saml2.callback_failed`). Sans configuration complète, utilisez la route
admin "secrète" ci-dessus.

## Version portable (copier l'application sur un autre PC)

Le dossier complet du projet (code, `vendor/`, base de données SQLite,
`.env`) peut être copié tel quel sur n'importe quel autre PC Windows.

**Seul prérequis sur le nouveau PC : Docker Desktop** (voir "Démarrage
rapide" plus haut).

1. Copiez tout le dossier du projet sur le nouveau PC (clé USB, partage
   réseau, cloud...).
2. Double-cliquez sur `demarrer.bat`.
3. Le conteneur détecte que `vendor/` et `database/database.sqlite` existent
   déjà : il ne réinstalle rien, ne touche pas à vos données, applique
   uniquement les migrations en attente, puis démarre le serveur sur
   `http://localhost:8000/connexion`.

Les données (professeurs, évènements, inscriptions, configuration mail...)
suivent la copie puisqu'elles vivent dans `database/database.sqlite`, un
simple fichier. Pour repartir d'une base vierge sur la nouvelle machine à la
place, supprimez `database/database.sqlite` avant de lancer `demarrer.bat` :
il en recréera une neuve avec les données de démonstration.

Si le port `8000` est déjà utilisé par autre chose sur le nouveau PC, changez
le port publié dans `docker-compose.yml` (`"127.0.0.1:8000:8000"` →
`"127.0.0.1:8080:8000"`, par exemple) et l'URL dans `demarrer.bat`. Laissez
`APP_URL` à `http://localhost:8000` : les gabarits (`resources/views/layouts/`)
ne chargent la feuille de style locale que pour cette valeur exacte.

## E-mails

Deux façons de configurer l'envoi :

- **Depuis l'interface** (recommandé) : Gestion des mails → Configuration
  SMTP, en tant qu'administrateur. Prend effet immédiatement, sans toucher au
  serveur.
- **Via `.env`** : `MAIL_MAILER=smtp` + `MAIL_HOST`/`MAIL_USERNAME`/...
  (utilisé uniquement tant qu'aucune configuration SMTP n'est enregistrée
  depuis l'interface).

Par défaut (`MAIL_MAILER=log`), les e-mails sont écrits dans
`storage/logs/laravel.log` au lieu d'être réellement envoyés — pratique pour
tester sans serveur SMTP.

Les e-mails sont envoyés de façon synchrone (pas de file d'attente) pour
rester simples à exploiter. Si le volume d'envoi devient important, ajoutez
`implements ShouldQueue` aux classes dans `app/Mail/` et lancez
`php artisan queue:work`.

## Gabarits de mail automatiques

Les gabarits de mail à déclencheur planifié (date/heure précise, récurrence,
délai avant un évènement) sont vérifiés chaque minute par le planificateur
Laravel (`routes/console.php`). En développement, lancez :

```bash
php artisan schedule:work
```

En production, ajoutez une seule tâche planifiée (cron, ou Planificateur de
tâches Windows) :

```
* * * * * cd /chemin/vers/le/projet && php artisan schedule:run >> /dev/null 2>&1
```

Les gabarits à déclencheur "bloc" (dès qu'un professeur s'inscrit, se
désinscrit, ou complète sa charge) ne dépendent pas de cette tâche
planifiée : ils partent immédiatement, au moment même de l'action.

## Tests

Avec Docker (aucun PHP sur le PC) :

```bash
docker compose run --rm --no-deps app php vendor/bin/phpunit
```

Sans Docker : `php artisan test`.

Les tests tournent **toujours** sur une base SQLite en mémoire : ils ne
touchent jamais `database/database.sqlite`, même si `DB_DATABASE` pointe
dessus (cas du conteneur). `tests/CreatesApplication.php` impose la base de
test et refuse de démarrer si ce n'est pas le cas (sinon `RefreshDatabase`
viderait la vraie base).

Inclus :
- `tests/Unit/WorkloadServiceTest.php` — barème (nombre d'évènements requis), cycle bisannuel,
  progression du statut de conformité.
- `tests/Feature/RegistrationTest.php` — inscription par domaine, respect de
  l'ouverture/fermeture des inscriptions, désinscription réservée à l'admin,
  tranches horaires (une ou plusieurs, toute la journée, ajout ultérieur,
  1 évènement par tranche, retrait d'une tranche par l'admin).

## Passer à une autre base de données (MySQL/MariaDB)

Le projet utilise SQLite par défaut (aucune installation de serveur de base
de données nécessaire, ce qui est aussi ce qui rend la version portable
possible). Pour utiliser MySQL, décommentez les lignes `DB_*` correspondantes
dans `.env` (voir `.env.example`) et relancez `php artisan migrate`.
