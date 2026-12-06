<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ComplianceStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProfesseurRequest;
use App\Http\Requests\Admin\UpdateProfesseurRequest;
use App\Models\Domain;
use App\Models\Section;
use App\Models\User;
use App\Services\ProfesseurExportService;
use App\Services\ProfesseurService;
use App\Services\WorkloadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfesseurController extends Controller
{
    public function __construct(
        private readonly ProfesseurService $professeurs,
        private readonly WorkloadService $workload,
        private readonly ProfesseurExportService $export,
    ) {
    }

    /**
     * Liste des comptes ET tableau de conformite des charges, reunis en une
     * seule page (les deux parlent des memes professeurs). Les comptes admin
     * apparaissent dans la liste mais n'ont pas de charge a suivre.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $domainId = $request->integer('domaine') ?: null;
        $sectionId = $request->integer('section') ?: null;
        $status = $request->filled('statut') ? ComplianceStatus::from($request->string('statut')) : null;

        $users = User::query()
            ->with(['domain', 'section'])
            ->when($domainId, fn ($query) => $query->where('domain_id', $domainId))
            ->when($sectionId, fn ($query) => $query->where('section_id', $sectionId))
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        $rows = $users
            ->map(fn (User $user) => [
                'user' => $user,
                'summary' => $user->isProfesseur() ? $this->workload->summaryFor($user) : null,
            ])
            ->when($status, fn ($rows) => $rows->filter(
                fn (array $row) => $row['summary'] && $row['summary']['status'] === $status
            )->values());

        $professeurRows = $rows->filter(fn (array $row) => $row['summary'] !== null);

        return view('admin.professeurs.index', [
            'rows' => $rows,
            'domains' => Domain::orderBy('name')->get(),
            'sections' => Section::with('domain')->orderBy('name')->get(),
            'statuses' => ComplianceStatus::cases(),
            'selectedDomainId' => $domainId,
            'selectedSectionId' => $sectionId,
            'selectedStatus' => $status,
            'totalProfesseurs' => $professeurRows->count(),
            'compliantCount' => $professeurRows->where('summary.status', ComplianceStatus::Compliant)->count(),
            'inProgressCount' => $professeurRows->where('summary.status', ComplianceStatus::InProgress)->count(),
            'notStartedCount' => $professeurRows->where('summary.status', ComplianceStatus::NotStarted)->count(),
        ]);
    }

    /**
     * Exporte la totalite des professeurs (nom, prenom, e-mail, domaine,
     * section, charge, charge restante, nombre d'evenements inscrits) sous
     * forme de fichier Excel (.xlsx) - voir App\Services\ProfesseurExportService.
     */
    public function export(): StreamedResponse
    {
        $this->authorize('viewAny', User::class);

        $filename = 'professeurs-'.now()->format('Y-m-d').'.xlsx';

        return response()->streamDownload(function () {
            echo $this->export->export();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('admin.professeurs.create', [
            'domains' => Domain::orderBy('name')->get(),
            'sections' => Section::orderBy('name')->get(),
            'roles' => UserRole::cases(),
        ]);
    }

    public function store(StoreProfesseurRequest $request): RedirectResponse
    {
        $this->professeurs->create($request->validated());

        return redirect()->route('admin.professeurs.index')
            ->with('status', "Compte créé. La personne pourra se connecter avec son compte de l'école (SSO).");
    }

    public function show(User $professeur): View
    {
        $this->authorize('view', $professeur);

        return view('admin.professeurs.show', [
            'professeur' => $professeur->load(['domain', 'section', 'registrations.event', 'registrations.timeSlots']),
            'summary' => $professeur->isProfesseur() ? $this->workload->summaryFor($professeur) : null,
        ]);
    }

    public function edit(User $professeur): View
    {
        $this->authorize('update', $professeur);

        return view('admin.professeurs.edit', [
            'professeur' => $professeur,
            'domains' => Domain::orderBy('name')->get(),
            'sections' => Section::orderBy('name')->get(),
            'roles' => UserRole::cases(),
        ]);
    }

    public function update(UpdateProfesseurRequest $request, User $professeur): RedirectResponse
    {
        $this->professeurs->update($professeur, $request->validated());

        return redirect()->route('admin.professeurs.index')->with('status', 'Compte mis à jour.');
    }

    public function destroy(User $professeur): RedirectResponse
    {
        $this->authorize('delete', $professeur);

        $this->professeurs->delete($professeur);

        return redirect()->route('admin.professeurs.index')->with('status', 'Compte supprimé.');
    }
}
