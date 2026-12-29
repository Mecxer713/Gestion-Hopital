<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Diagnostics\Http;

use App\Http\Controllers\Controller;
use App\Support\Tableau;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Modules\Diagnostics\Models\CodeDiagnostic;
use Modules\Diagnostics\Services\CatalogueService;

class CatalogueController extends Controller
{
    public function __construct(private CatalogueService $catalogue) {}

    public function index()
    {
        return Tableau::de(CodeDiagnostic::orderBy('code'), 'CODES_DIAGNOSTIC')
            ->chercher('Code ou maladie', 'code', 'libelle')
            ->choix('declarer', 'À déclarer', ['oui' => 'Oui', 'non' => 'Non'], fn ($q, $oui) => $q->where('a_declarer', $oui === 'oui'))
            ->choix('propose', 'Proposé aux médecins', ['oui' => 'Oui', 'non' => 'Non'], fn ($q, $oui) => $q->where('actif', $oui === 'oui'))
            ->excel('codes-diagnostic', ['Code' => 'code', 'Libellé' => 'libelle', 'À déclarer' => fn ($c) => (bool) $c->a_declarer, 'Proposé' => fn ($c) => (bool) $c->actif])
            ->importer('codes-diagnostic')
            ->rendre('Diagnostics/Catalogue', 'codes', par: 50);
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
