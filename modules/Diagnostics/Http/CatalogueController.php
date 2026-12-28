<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Diagnostics\Http;

use App\Http\Controllers\Controller;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Diagnostics\Models\CodeDiagnostic;
use Modules\Diagnostics\Services\CatalogueService;

class CatalogueController extends Controller
{
    public function __construct(private CatalogueService $catalogue) {}

    public function index(Request $request)
    {
        $filtres = $request->validate(['search' => 'nullable|string|max:100']);

        return Inertia::render('Diagnostics/Catalogue', [
            'codes' => CodeDiagnostic::when($filtres['search'] ?? null, fn ($q, $t) => $q->where(fn ($q) => $q->whereLike('code', "{$t}%")->orWhereLike('libelle', "%{$t}%")))
                ->orderBy('code')->paginate(50)->withQueryString(),
            'filters' => $filtres,
        ]);
    }

    public function importer(Request $request)
    {
        $request->validate(['fichier' => 'required|file|mimes:csv,txt|max:5120']);

        return $this->charger($request->file('fichier')->getRealPath());
    }

    public function depart()
    {
        return $this->charger(__DIR__ . '/../codes-depart.csv');
    }

    public function update(Request $request, CodeDiagnostic $code)
    {
        $code->update($request->validate(['a_declarer' => 'required|boolean', 'actif' => 'required|boolean']));

        return redirect()->back()->with('success', "Code {$code->code} mis à jour.");
    }

    private function charger(string $chemin)
    {
        abort_unless(Tenant::id(), 403, 'Choisissez d\'abord un hôpital.');
        $nombre = $this->catalogue->importer($chemin, Tenant::id());

        return redirect()->back()->with('success', "{$nombre} codes chargés.");
    }
}
