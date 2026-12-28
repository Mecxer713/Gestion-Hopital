<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Http;

use App\Http\Controllers\Controller;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Modules\Facturation\Models\Tarif;
use Modules\Facturation\Services\FacturationService;

class TarifController extends Controller
{
    public function __construct(private FacturationService $facturation) {}

    public function index()
    {
        return Inertia::render('Tarifs/Index', [
            'tarifs' => Tarif::orderBy('categorie')->orderBy('libelle')->get(),
            'categories' => Tarif::CATEGORIES,
            'devises' => $this->facturation->devisesAutorisees(Tenant::current()),
        ]);
    }

    public function store(Request $request)
    {
        Tarif::create($this->valider($request));

        return redirect()->back()->with('success', 'Tarif ajouté.');
    }

    /** Les factures déjà établies gardent leur prix. */
    public function update(Request $request, Tarif $tarif)
    {
        $tarif->update($this->valider($request, $tarif));

        return redirect()->back()->with('success', 'Tarif modifié.');
    }

    public function destroy(Tarif $tarif)
    {
        $tarif->delete();

        return redirect()->back()->with('success', 'Tarif supprimé.');
    }

    private function valider(Request $request, ?Tarif $tarif = null): array
    {
        return $request->validate([
            'libelle' => ['required', 'string', 'max:255',
                Tenant::unique('tarifs', 'libelle')->where('devise', $request->input('devise'))->withoutTrashed()->ignore($tarif)],
            'categorie' => ['required', Rule::in(Tarif::CATEGORIES)],
            'prix' => 'required|numeric|min:0.01|max:99999999',
            'devise' => ['required', Rule::in($this->facturation->devisesAutorisees(Tenant::current()))],
            'actif' => 'boolean',
        ]);
    }
}
