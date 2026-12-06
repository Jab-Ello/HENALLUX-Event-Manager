<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ProfesseurImportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class ProfesseurImportController extends Controller
{
    public function __construct(private readonly ProfesseurImportService $importer)
    {
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('admin.professeurs.import');
    }

    public function store(Request $request): View
    {
        $this->authorize('create', User::class);

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120'],
        ], [
            'file.mimes' => 'Le fichier doit être un classeur Excel (.xlsx) ou un fichier CSV (.csv).',
        ]);

        try {
            $result = $this->importer->import($request->file('file'));
        } catch (Throwable $e) {
            return view('admin.professeurs.import', ['fileError' => $e->getMessage()]);
        }

        return view('admin.professeurs.import_result', [
            'created' => $result['created'],
            'importErrors' => $result['errors'],
            'domainsCreated' => $result['domainsCreated'],
        ]);
    }
}
