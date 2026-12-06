<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EmailBodyFormat;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PreviewEmailTemplateRequest;
use App\Http\Requests\Admin\StoreEmailTemplateRequest;
use App\Models\EmailTemplate;
use App\Models\User;
use App\Services\Automation\EmailTemplateService;
use App\Services\Automation\VariableRenderer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * CRUD des templates de contenu reutilisables (voir App\Models\EmailTemplate).
 * Comme le reste de l'espace "Gestion des mails", pas de Policy dediee : on
 * reutilise l'habilitation "viewAny User" (+ le middleware "admin" qui
 * protege deja tout le groupe de routes).
 */
class EmailTemplateController extends Controller
{
    public function __construct(
        private readonly EmailTemplateService $templates,
        private readonly VariableRenderer $renderer,
    ) {
    }

    public function create(): View
    {
        $this->authorize('viewAny', User::class);

        return view('admin.mails.templates.create');
    }

    public function store(StoreEmailTemplateRequest $request): RedirectResponse
    {
        $this->templates->create($request->validated(), $request->user());

        return redirect()->route('admin.mails.index')->with('status', 'Template de contenu créé.');
    }

    public function edit(EmailTemplate $template): View
    {
        $this->authorize('viewAny', User::class);

        return view('admin.mails.templates.edit', ['template' => $template]);
    }

    public function update(StoreEmailTemplateRequest $request, EmailTemplate $template): RedirectResponse
    {
        $this->templates->update($template, $request->validated());

        return redirect()->route('admin.mails.index')->with('status', 'Template de contenu mis à jour.');
    }

    public function destroy(EmailTemplate $template): RedirectResponse
    {
        $this->authorize('viewAny', User::class);

        if ($template->isSystem()) {
            return redirect()->route('admin.mails.index')
                ->with('error', "Impossible de supprimer \"{$template->name}\" : template système utilisé pour les e-mails de mot de passe. Vous pouvez toujours en modifier le contenu.");
        }

        if ($template->isUsedByAutomations()) {
            return redirect()->route('admin.mails.index')
                ->with('error', "Impossible de supprimer \"{$template->name}\" : au moins une automatisation l'utilise encore.");
        }

        $this->templates->delete($template);

        return redirect()->route('admin.mails.index')->with('status', 'Template de contenu supprimé.');
    }

    /**
     * Apercu instantane (voir UI/UX -- Email preview) : rendu avec des
     * donnees d'exemple, sans envoyer de mail. "isHtml" indique au JS
     * appelant (voir resources/views/admin/mails/automations/_form.blade.php)
     * si "body" est du HTML pret a afficher tel quel ou du texte brut d'un
     * template jamais rouvert dans l'editeur enrichi (voir App\Enums\EmailBodyFormat).
     */
    public function preview(EmailTemplate $template): JsonResponse
    {
        $this->authorize('viewAny', User::class);

        return response()->json([
            'subject' => $this->renderer->renderWithSampleData($template->subject),
            'body' => $this->renderer->renderWithSampleData($template->body),
            'isHtml' => $template->body_format === EmailBodyFormat::Html,
        ]);
    }

    public function sendPreview(PreviewEmailTemplateRequest $request, EmailTemplate $template): RedirectResponse
    {
        $this->templates->sendPreview($template, $request->validated('email'));

        return redirect()->route('admin.mails.index')
            ->with('status', "E-mail de test pour \"{$template->name}\" envoyé à {$request->validated('email')}.");
    }
}
