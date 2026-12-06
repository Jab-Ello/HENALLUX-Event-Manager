<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ConditionOperator;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAutomationRequest;
use App\Models\Automation;
use App\Models\Domain;
use App\Models\EmailTemplate;
use App\Models\Section;
use App\Models\User;
use App\Services\Automation\AutomationService;
use App\Support\Automation\ConditionFieldRegistry;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * CRUD des automatisations (voir App\Models\Automation) et actions admin
 * (execution manuelle, activation/desactivation). La liste elle-meme est
 * affichee par MailController::index.
 */
class AutomationController extends Controller
{
    public function __construct(private readonly AutomationService $automations)
    {
    }

    public function create(): View
    {
        $this->authorize('viewAny', User::class);

        return view('admin.mails.automations.create', $this->formData());
    }

    public function store(StoreAutomationRequest $request): RedirectResponse
    {
        $this->automations->create($request->validated(), $request->user());

        return redirect()->route('admin.mails.index')->with('status', 'Automatisation créée.');
    }

    public function edit(Automation $automation): View
    {
        $this->authorize('viewAny', User::class);

        $automation->load('actions');

        return view('admin.mails.automations.edit', $this->formData() + ['automation' => $automation]);
    }

    public function update(StoreAutomationRequest $request, Automation $automation): RedirectResponse
    {
        $this->automations->update($automation, $request->validated());

        return redirect()->route('admin.mails.index')->with('status', 'Automatisation mise à jour.');
    }

    public function destroy(Automation $automation): RedirectResponse
    {
        $this->authorize('viewAny', User::class);

        $this->automations->delete($automation);

        return redirect()->route('admin.mails.index')->with('status', 'Automatisation supprimée.');
    }

    public function toggle(Automation $automation): RedirectResponse
    {
        $this->authorize('viewAny', User::class);

        $automation = $this->automations->toggle($automation);

        return redirect()->route('admin.mails.index')
            ->with('status', $automation->enabled ? "Automatisation \"{$automation->name}\" activée." : "Automatisation \"{$automation->name}\" désactivée.");
    }

    /**
     * Execution manuelle ("Envoyer maintenant") -- voir
     * AutomationService::runManually().
     */
    public function run(Automation $automation): RedirectResponse
    {
        $this->authorize('viewAny', User::class);

        $result = $this->automations->runManually($automation, auth()->user());

        $message = match ($result['status']) {
            'sent' => "Automatisation \"{$automation->name}\" exécutée : {$result['recipients_count']} destinataire(s).",
            'skipped' => "Rien à envoyer : {$result['error']}",
            default => "Échec de l'exécution : {$result['error']}",
        };

        return redirect()->route('admin.mails.index')->with($result['status'] === 'failed' ? 'error' : 'status', $message);
    }

    /**
     * Jeux de donnees communs aux formulaires de creation/edition : choix de
     * professeurs/domaines/sections pour l'audience, templates de contenu
     * disponibles pour l'action, et le registre de champs de condition (voir
     * ConditionFieldRegistry) serialise pour le generateur de regles JS.
     */
    private function formData(): array
    {
        return [
            'professeurs' => User::query()->professeurs()->with(['domain', 'section'])
                ->orderBy('last_name')->orderBy('first_name')->get(),
            'domains' => Domain::query()->orderBy('name')->get(),
            'sections' => Section::query()->with('domain')->orderBy('name')->get(),
            'emailTemplates' => EmailTemplate::query()->orderBy('name')->get(),
            'conditionFields' => collect(ConditionFieldRegistry::all())->map(fn (array $def, string $key) => [
                'key' => $key,
                'label' => $def['label'],
                'type' => $def['type'],
                'group' => $def['group'],
                'options' => $def['options'] ?? null,
                'operators' => collect(ConditionOperator::forType($def['type']))
                    ->map(fn ($op) => ['value' => $op->value, 'label' => $op->label(), 'unary' => $op->isUnary()])
                    ->values(),
            ])->values(),
            'triggerOptions' => collect(\App\Enums\AutomationTriggerType::cases())->map(fn ($t) => [
                'value' => $t->value,
                'label' => $t->label(),
                'description' => $t->description(),
                'requiresDelay' => $t->requiresDelayConfig(),
                'supportsOptionalDelay' => $t->supportsOptionalDelay(),
                'context' => match (true) {
                    in_array($t, [
                        \App\Enums\AutomationTriggerType::RegistrationCreated,
                        \App\Enums\AutomationTriggerType::RegistrationCancelled,
                        \App\Enums\AutomationTriggerType::WorkloadCompleted,
                    ], true) => 'professor',
                    in_array($t, [
                        \App\Enums\AutomationTriggerType::EventCreated,
                        \App\Enums\AutomationTriggerType::EventApproaching,
                    ], true) => 'event',
                    default => null,
                },
            ])->values(),
            'audienceOptions' => collect(\App\Enums\AutomationAudienceType::cases())->map(fn ($a) => [
                'value' => $a->value,
                'label' => $a->label(),
                'description' => $a->description(),
                'requiresProfessor' => $a->requiresProfessorContext(),
                'requiresEvent' => $a->requiresEventContext(),
            ])->values(),
        ];
    }
}
