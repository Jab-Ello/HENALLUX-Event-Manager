<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DomainController;
use App\Http\Controllers\Admin\EventController as AdminEventController;
use App\Http\Controllers\Admin\EventStandController;
use App\Http\Controllers\Admin\AutomationController;
use App\Http\Controllers\Admin\EmailTemplateController;
use App\Http\Controllers\Admin\MailController as AdminMailController;
use App\Http\Controllers\Admin\ProfesseurController;
use App\Http\Controllers\Admin\ProfesseurImportController;
use App\Http\Controllers\Admin\RegistrationController as AdminRegistrationController;
use App\Http\Controllers\Admin\SectionController;
use App\Http\Controllers\Admin\SiteSettingsController;
use App\Http\Controllers\Admin\StatisticsController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\KeycloakSamlController;
use App\Http\Controllers\Auth\KeycloakSsoController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Professeur\EventController as ProfesseurEventController;
use App\Http\Controllers\Professeur\RegistrationController as ProfesseurRegistrationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SchedulerController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

// Declencheur externe du planificateur (templates de mail automatiques), pour
// un hebergement sans cron natif - voir SchedulerController. Protege par un
// jeton (SCHEDULER_TOKEN), pas par une session : doit rester hors des
// groupes de middleware "auth"/"guest".
Route::post('/taches/planificateur', [SchedulerController::class, 'run'])->name('scheduler.run');

// --- Authentification -----------------------------------------------------
// Connexion publique reservee au SSO Keycloak (domaine @henallux.email_domain
// - voir Auth\KeycloakSsoController) : aucune auto-inscription, aucune
// connexion classique par mot de passe n'est accessible publiquement. A la
// premiere connexion d'une adresse encore inconnue, la personne complete son
// "profil metier" (domaine/section/charge - voir editProfile()/storeProfile())
// avant que son compte ne soit reellement cree ; un compte deja cree/importe
// par un administrateur (voir Admin\ProfesseurController) se connecte
// directement, sans etape supplementaire.

// --- Retours SAML2 (paquet rootinc/laravel-saml2-middleware) -----------------
// Declarees aupres de Keycloak (voir README.md) : "login/saml2callback" est
// l'URL ACS ou le navigateur POSTe la reponse SAML (exemptee de CSRF, voir
// bootstrap/app.php), "logout/saml2callback" le retour de deconnexion.
// DELIBEREMENT hors du groupe "guest" ci-dessous (un utilisateur deja
// connecte doit pouvoir terminer un aller-retour SAML). La logique metier
// (domaine, connexion, profil a completer) est dans
// Auth\KeycloakSamlController::success().
Route::get('/saml2/metadata', [KeycloakSamlController::class, 'saml2metadata'])->name('saml2.metadata');
Route::post('/login/saml2callback', [KeycloakSamlController::class, 'saml2callback'])->name('saml2.callback');
Route::get('/logout/saml2', [KeycloakSamlController::class, 'saml2logout'])->name('saml2.logout');
Route::match(['GET', 'POST'], '/logout/saml2callback', [KeycloakSamlController::class, 'logoutcallback'])->name('saml2.logout.callback');

Route::middleware('guest')->group(function () {
    Route::get('/connexion', [LoginController::class, 'create'])->name('login');

    // --- Connexion SSO Keycloak (SAML2, voir Auth\KeycloakSsoController) --
    // "/login/saml2" : meme point d'entree que la procedure du paquet, avec
    // le garde-fou "SSO pas encore configure" de redirect().
    Route::get('/connexion/keycloak', [KeycloakSsoController::class, 'redirect'])->name('sso.keycloak.redirect');
    Route::get('/login/saml2', [KeycloakSsoController::class, 'redirect'])->name('saml2.login');
    Route::get('/inscription/finaliser', [KeycloakSsoController::class, 'editProfile'])->name('sso.complete-profile');
    Route::post('/inscription/finaliser', [KeycloakSsoController::class, 'storeProfile'])->name('sso.complete-profile.store');

    // --- Connexion administrateur (route "secrete", voir config/henallux.php
    // "admin_login_path") --------------------------------------------------
    // Seule porte d'entree restante pour une connexion classique par
    // identifiant/mot de passe : n'est affichee/liee nulle part dans
    // l'application, son chemin (configurable via ADMIN_LOGIN_PATH) tient
    // lieu de "secret". LoginController::store() y verifie en plus que le
    // compte authentifie est bien un administrateur (voir EnsureUserIsAdmin
    // pour la meme regle appliquee une fois connecte).
    Route::prefix(config('henallux.admin_login_path'))->group(function () {
        Route::get('/', [LoginController::class, 'adminCreate'])->name('admin.login');
        // throttle:5,1 : 5 tentatives par minute et par adresse IP (limiteur
        // generique Laravel, cle par defaut = IP pour un visiteur non connecte -
        // voir Illuminate\Routing\Middleware\ThrottleRequests). Sans ceci, rien
        // n'empechait un essai automatise de mots de passe en boucle (brute
        // force) sur un compte connu, notamment le compte admin par defaut cree
        // par AdminUserSeeder avant que l'administrateur n'ait pense a le
        // changer (voir aussi EnsureUserHasChangedDefaultPassword).
        Route::post('/', [LoginController::class, 'store'])->name('admin.login.store')->middleware('throttle:5,1');

        Route::get('/mot-de-passe-oublie', [ForgotPasswordController::class, 'create'])->name('password.request');
        // Meme raisonnement que ci-dessus : sans limite, un tiers pourrait
        // faire envoyer un e-mail de reinitialisation en boucle vers une adresse
        // arbitraire (nuisance) ou essayer un grand nombre de jetons/adresses.
        Route::post('/mot-de-passe-oublie', [ForgotPasswordController::class, 'store'])->name('password.email')->middleware('throttle:5,1');
        Route::get('/reinitialiser-mot-de-passe/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
        Route::post('/reinitialiser-mot-de-passe', [ResetPasswordController::class, 'store'])->name('password.update')->middleware('throttle:5,1');
    });
});

Route::middleware('auth')->group(function () {
    Route::post('/deconnexion', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/tableau-de-bord', [DashboardController::class, 'index'])->name('dashboard');

    // --- Profil personnel (accessible a tout utilisateur connecte) ---------
    Route::get('/mon-profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/mon-profil', [ProfileController::class, 'update'])->name('profile.update');

    // --- Espace professeur -------------------------------------------------
    Route::middleware('professeur')->prefix('mes-evenements')->name('professeur.')->group(function () {
        Route::get('/', [ProfesseurEventController::class, 'index'])->name('events.index');
        Route::get('/{evenement}', [ProfesseurEventController::class, 'show'])->name('events.show');
        Route::post('/{evenement}/inscription', [ProfesseurRegistrationController::class, 'store'])->name('registrations.store');
    });

    Route::middleware('professeur')->prefix('mes-inscriptions')->name('professeur.registrations.')->group(function () {
        Route::put('/{inscription}/frequentation', [ProfesseurRegistrationController::class, 'updateAttendance'])
            ->name('attendance');
    });

    // --- Espace administrateur ----------------------------------------------
    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard.index');

        Route::get('professeurs-import', [ProfesseurImportController::class, 'create'])->name('professeurs.import.create');
        Route::post('professeurs-import', [ProfesseurImportController::class, 'store'])->name('professeurs.import.store');
        // Doit rester avant Route::resource('professeurs', ...) : sinon la route
        // "show" du resource (professeurs/{professeur}) intercepterait
        // "professeurs/export" en essayant de resoudre un professeur nomme "export".
        Route::get('professeurs/export', [ProfesseurController::class, 'export'])->name('professeurs.export');

        // 'create' exclu : la création de domaines/sections se fait via des
        // modales sur la page d'index (voir DomainController::index()), pas
        // via une page dédiée.
        Route::resource('domaines', DomainController::class)->except(['show', 'create']);
        Route::resource('sections', SectionController::class)->except(['show', 'create']);
        Route::resource('professeurs', ProfesseurController::class);
        Route::resource('evenements', AdminEventController::class);

        Route::post('evenements/{evenement}/bascule-inscriptions', [AdminEventController::class, 'toggleRegistration'])
            ->name('evenements.toggle');
        Route::post('evenements/{evenement}/inscrire/{professeur}', [AdminRegistrationController::class, 'store'])
            ->name('registrations.store');
        Route::delete('inscriptions/{inscription}', [AdminRegistrationController::class, 'destroy'])
            ->name('registrations.destroy');
        // Retrait d'une seule tranche horaire d'une inscription (le service
        // verifie que le creneau fait bien partie de cette inscription).
        Route::delete('inscriptions/{inscription}/creneaux/{creneau}', [AdminRegistrationController::class, 'destroyTimeSlot'])
            ->name('registrations.time-slots.destroy');

        // --- Stands d'evenements (plusieurs stands possibles par evenement) --
        Route::prefix('evenements/{evenement}/stands')->name('evenements.stands.')->group(function () {
            Route::get('/creer', [EventStandController::class, 'create'])->name('create');
            Route::post('/', [EventStandController::class, 'store'])->name('store');
            Route::get('/{stand}/modifier', [EventStandController::class, 'edit'])->name('edit');
            Route::put('/{stand}', [EventStandController::class, 'update'])->name('update');
            Route::delete('/{stand}', [EventStandController::class, 'destroy'])->name('destroy');
            // Affectation a un stand d'un professeur deja inscrit a l'evenement
            // (bouton "+"), et retrait (bouton "x" a cote de son nom).
            Route::post('/{stand}/professeurs', [EventStandController::class, 'assignProfesseur'])->name('professeurs.store');
            Route::delete('/{stand}/professeurs/{professeur}', [EventStandController::class, 'removeProfesseur'])->name('professeurs.destroy');
        });

        Route::get('statistiques', [StatisticsController::class, 'index'])->name('statistics.index');

        // --- Gestion des mails : templates de contenu reutilisables (voir
        // App\Models\EmailTemplate) et automatisations QUAND/SI/POUR/ALORS
        // (voir App\Models\Automation) ---------------------------------
        Route::prefix('mails')->name('mails.')->group(function () {
            Route::get('/', [AdminMailController::class, 'index'])->name('index');

            Route::resource('templates', EmailTemplateController::class)->except(['index', 'show']);
            Route::get('/templates/{template}/apercu', [EmailTemplateController::class, 'preview'])->name('templates.preview');
            Route::post('/templates/{template}/tester', [EmailTemplateController::class, 'sendPreview'])->name('templates.tester');

            Route::resource('automatisations', AutomationController::class)
                ->except(['index', 'show'])
                ->parameters(['automatisations' => 'automation']);
            Route::post('/automatisations/{automation}/executer', [AutomationController::class, 'run'])->name('automatisations.run');
            Route::post('/automatisations/{automation}/activer', [AutomationController::class, 'toggle'])->name('automatisations.toggle');
        });

        // --- Configuration du site : nom de l'application, serveur SMTP
        // (deplace ici depuis "Gestion des mails") et sauvegarde/historique
        // des donnees -- voir Admin\SiteSettingsController. ------------------
        Route::prefix('parametres')->name('parametres.')->group(function () {
            Route::get('/', [SiteSettingsController::class, 'edit'])->name('edit');
            Route::put('/general', [SiteSettingsController::class, 'updateGeneral'])->name('general.update');
            Route::put('/charges', [SiteSettingsController::class, 'updateWorkload'])->name('charges.update');
            Route::put('/smtp', [SiteSettingsController::class, 'updateSmtp'])->name('smtp.update');
            Route::post('/smtp/test', [SiteSettingsController::class, 'sendTestMail'])->name('smtp.test');
            Route::post('/sauvegardes', [SiteSettingsController::class, 'storeBackup'])->name('backups.store');
            Route::get('/sauvegardes/{backup}', [SiteSettingsController::class, 'downloadBackup'])->name('backups.download');
            Route::delete('/sauvegardes/{backup}', [SiteSettingsController::class, 'destroyBackup'])->name('backups.destroy');
        });
    });
});
