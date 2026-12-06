<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreDomainRequest;
use App\Http\Requests\Admin\UpdateDomainRequest;
use App\Models\Domain;
use App\Models\Section;
use App\Models\User;
use App\Services\DomainService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DomainController extends Controller
{
    public function __construct(private readonly DomainService $domains)
    {
    }

    /**
     * Page unique regroupant la gestion des domaines et de leurs sections
     * (vue hiérarchique) : la création de domaines/sections se fait via des
     * modales sur cette page ; la modification détaillée reste sur des pages
     * dédiées (admin.domaines.edit / admin.sections.edit).
     */
    public function index(): View
    {
        $this->authorize('viewAny', Domain::class);
        $this->authorize('viewAny', Section::class);

        return view('admin.domains.index', [
            'domains' => Domain::withCount(['users', 'events'])
                ->with(['sections' => fn ($query) => $query->withCount('users')->orderBy('name')])
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(StoreDomainRequest $request): RedirectResponse
    {
        $domain = $this->domains->create($request->validated());

        return redirect()->route('admin.domaines.index')
            ->with('status', 'Domaine créé.')
            ->with('expanded_domain_id', $domain->id);
    }

    public function edit(Domain $domaine): View
    {
        $this->authorize('update', $domaine);

        return view('admin.domains.edit', [
            'domain' => $domaine,
            'professeurs' => User::query()->professeurs()->with('domain')->orderBy('last_name')->orderBy('first_name')->get(),
            'assignedIds' => $domaine->users()->professeurs()->pluck('id')->all(),
        ]);
    }

    public function update(UpdateDomainRequest $request, Domain $domaine): RedirectResponse
    {
        $this->domains->update($domaine, $request->validated());

        return redirect()->route('admin.domaines.index')->with('status', 'Domaine mis à jour.');
    }

    public function destroy(Domain $domaine): RedirectResponse
    {
        $this->authorize('delete', $domaine);

        $this->domains->delete($domaine);

        return redirect()->route('admin.domaines.index')->with('status', 'Domaine supprimé.');
    }
}
