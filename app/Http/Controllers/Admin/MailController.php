<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Automation;
use App\Models\EmailTemplate;
use App\Models\User;
use Illuminate\View\View;

/**
 * Page d'accueil de l'espace "Gestion des mails" : automatisations (QUAND /
 * SI / POUR / ALORS -- voir App\Models\Automation) et templates de contenu
 * réutilisables (voir App\Models\EmailTemplate, App\Http\Controllers\Admin\AutomationController,
 * App\Http\Controllers\Admin\EmailTemplateController).
 *
 * Il n'existe pas de Policy dédiée aux mails : on réutilise l'habilitation
 * "viewAny User" qui caractérise déjà les actions réservées à un
 * administrateur, en plus du middleware "admin" qui protège tout le groupe
 * de routes.
 */
class MailController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', User::class);

        return view('admin.mails.index', [
            'automations' => Automation::query()->with('actions')->withCount('runs')->latest()->get(),
            'emailTemplates' => EmailTemplate::query()->latest()->get(),
        ]);
    }
}
