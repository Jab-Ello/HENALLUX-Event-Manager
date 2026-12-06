<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateMailSettingsRequest;
use App\Http\Requests\Admin\UpdateSiteSettingsRequest;
use App\Http\Requests\Admin\UpdateWorkloadSettingsRequest;
use App\Models\Backup;
use App\Models\User;
use App\Services\BackupService;
use App\Services\MailSettingsService;
use App\Services\SiteSettingsService;
use App\Services\WorkloadSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Page de configuration du site, tout-en-un : nom de l'application, serveur
 * SMTP (deplace ici depuis Admin\MailController -- il n'existe plus de page
 * dediee "Configuration SMTP") et sauvegarde/historique des donnees.
 *
 * Comme MailController, il n'existe pas de Policy dediee : on reutilise
 * l'habilitation "viewAny User" qui caracterise les actions admin, en plus
 * du middleware "admin" qui protege tout le groupe de routes.
 */
class SiteSettingsController extends Controller
{
    public function __construct(
        private readonly SiteSettingsService $siteSettings,
        private readonly MailSettingsService $mailSettings,
        private readonly BackupService $backups,
        private readonly WorkloadSettingsService $workloadSettings,
    ) {
    }

    public function edit(): View
    {
        $this->authorize('viewAny', User::class);

        return view('admin.parametres.edit', [
            'siteSettings' => $this->siteSettings->current(),
            'mailSettings' => $this->mailSettings->current(),
            'backups' => $this->backups->history(),
            'workloadSettings' => $this->workloadSettings->current(),
            'workloadTiers' => $this->workloadSettings->tiersForDisplay(),
        ]);
    }

    public function updateGeneral(UpdateSiteSettingsRequest $request): RedirectResponse
    {
        $this->siteSettings->update($request->validated());

        return redirect()->route('admin.parametres.edit')
            ->with('status', 'Réglages généraux enregistrés.');
    }

    public function updateWorkload(UpdateWorkloadSettingsRequest $request): RedirectResponse
    {
        $this->workloadSettings->update($request->validated());

        return redirect()->route('admin.parametres.edit')
            ->with('status', 'Barème des charges de travail enregistré.');
    }

    public function updateSmtp(UpdateMailSettingsRequest $request): RedirectResponse
    {
        $this->mailSettings->update($request->validated());

        return redirect()->route('admin.parametres.edit')
            ->with('status', 'Configuration du serveur mail enregistrée.');
    }

    public function sendTestMail(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', User::class);

        $data = $request->validate([
            'test_email' => ['required', 'email'],
        ]);

        try {
            $this->mailSettings->sendTest($data['test_email']);
        } catch (Throwable $e) {
            throw ValidationException::withMessages([
                'test_email' => "Échec de l'envoi du mail de test : ".$e->getMessage(),
            ]);
        }

        return redirect()->route('admin.parametres.edit')
            ->with('status', 'E-mail de test envoyé à '.$data['test_email'].'.');
    }

    public function storeBackup(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', User::class);

        $backup = $this->backups->create($request->user());

        return redirect()->route('admin.parametres.edit')
            ->with('status', "Sauvegarde effectuée : {$backup->tables_count} table(s), {$backup->rows_count} ligne(s).");
    }

    public function downloadBackup(Backup $backup): StreamedResponse
    {
        $this->authorize('viewAny', User::class);

        return $this->backups->download($backup);
    }

    public function destroyBackup(Backup $backup): RedirectResponse
    {
        $this->authorize('viewAny', User::class);

        $this->backups->delete($backup);

        return redirect()->route('admin.parametres.edit')
            ->with('status', 'Sauvegarde supprimée.');
    }
}
