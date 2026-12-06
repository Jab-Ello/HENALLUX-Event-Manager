<?php

namespace App\Providers;

use App\Events\EventCreated;
use App\Events\RegistrationCancelled;
use App\Events\RegistrationCreated;
use App\Events\WorkloadCompleted;
use App\Listeners\Automation\HandleAutomationEvents;
use App\Models\Domain;
use App\Models\Event;
use App\Models\EventStand;
use App\Models\Registration;
use App\Models\Section;
use App\Models\User;
use App\Policies\DomainPolicy;
use App\Policies\EventPolicy;
use App\Policies\EventStandPolicy;
use App\Policies\RegistrationPolicy;
use App\Policies\SectionPolicy;
use App\Policies\UserPolicy;
use App\Services\MailSettingsService;
use App\Services\SiteSettingsService;
use Illuminate\Support\Facades\Event as EventFacade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Enregistrement explicite des policies (plutot que de compter sur la
        // convention d'auto-decouverte) pour que la matrice d'autorisation
        // reste facile a retrouver d'un coup d'oeil.
        Gate::policy(Event::class, EventPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Domain::class, DomainPolicy::class);
        Gate::policy(Registration::class, RegistrationPolicy::class);
        Gate::policy(Section::class, SectionPolicy::class);
        Gate::policy(EventStand::class, EventStandPolicy::class);

        // Enregistrement explicite des ecouteurs du moteur d'automatisation
        // (meme logique que les policies ci-dessus) : RegistrationService et
        // EventService se contentent d'emettre ces events, sans connaitre le
        // systeme de mail -- voir App\Listeners\Automation\HandleAutomationEvents
        // et App\Services\Automation\AutomationEngine.
        EventFacade::listen(RegistrationCreated::class, [HandleAutomationEvents::class, 'onRegistrationCreated']);
        EventFacade::listen(RegistrationCancelled::class, [HandleAutomationEvents::class, 'onRegistrationCancelled']);
        EventFacade::listen(WorkloadCompleted::class, [HandleAutomationEvents::class, 'onWorkloadCompleted']);
        EventFacade::listen(EventCreated::class, [HandleAutomationEvents::class, 'onEventCreated']);

        // Si un admin a configure un serveur SMTP depuis l'interface (voir
        // Admin\SiteSettingsController), on bascule dessus au demarrage
        // plutot que de rester sur le driver "log" de .env. Sans effet (et
        // sans erreur) tant qu'aucune configuration complete n'existe.
        $this->app->make(MailSettingsService::class)->applyToRuntimeConfig();

        // Meme principe pour le nom de l'application (config('app.name'),
        // donc APP_NAME) : si un admin l'a personnalise depuis la meme page,
        // on bascule dessus au demarrage. Comme tout le reste de l'appli lit
        // deja config('app.name') (titre, en-tete, pied des mails...), ce
        // seul appel suffit a propager le changement partout.
        $this->app->make(SiteSettingsService::class)->applyToRuntimeConfig();

        // Force les liens/redirections generes en https en production (l'appli
        // tourne derriere le proxy HTTPS de l'hebergeur, voir bootstrap/app.php).
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
