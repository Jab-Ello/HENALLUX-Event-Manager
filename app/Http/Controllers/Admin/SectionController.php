<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSectionRequest;
use App\Http\Requests\Admin\UpdateSectionRequest;
use App\Models\Domain;
use App\Models\Section;
use App\Services\SectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SectionController extends Controller
{
    public function __construct(private readonly SectionService $sections)
    {
    }

    /**
     * La liste des sections est désormais intégrée à la page des domaines
     * (vue hiérarchique). Cette route est conservée pour les liens existants
     * mais redirige simplement vers cette page unique.
     */
    public function index(): RedirectResponse
    {
        $this->authorize('viewAny', Section::class);

        return redirect()->route('admin.domaines.index');
    }

    public function store(StoreSectionRequest $request): RedirectResponse
    {
        $section = $this->sections->create($request->validated());

        return redirect()->route('admin.domaines.index')
            ->with('status', 'Section créée.')
            ->with('expanded_domain_id', $section->domain_id);
    }

    public function edit(Section $section): View
    {
        $this->authorize('update', $section);

        return view('admin.sections.edit', [
            'section' => $section,
            'domains' => Domain::orderBy('name')->get(),
        ]);
    }

    public function update(UpdateSectionRequest $request, Section $section): RedirectResponse
    {
        $this->sections->update($section, $request->validated());

        return redirect()->route('admin.domaines.index')->with('status', 'Section mise à jour.');
    }

    public function destroy(Section $section): RedirectResponse
    {
        $this->authorize('delete', $section);

        $this->sections->delete($section);

        return redirect()->route('admin.domaines.index')->with('status', 'Section supprimée.');
    }
}
