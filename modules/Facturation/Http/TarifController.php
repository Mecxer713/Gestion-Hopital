<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Extensions;
use App\Support\Devise;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Modules\Facturation\Models\Tarif;
use Modules\Facturation\Services\DeclarationFiscaleService;
use Modules\Patients\Models\Entreprise;

class TarifController extends Controller
{
    public function __construct(private DeclarationFiscaleService $fiscal) {}

    public function index()
    {
        return Inertia::render('Tarifs/Index', [
            'tarifs' => Tarif::orderBy('categorie')->orderBy('libelle')->get(),
            'categories' => Tarif::CATEGORIES,
            'groupes' => $this->fiscal->groupes(Tenant::current()),
            'programmes' => Entreprise::whereIn('type', Entreprise::PROGRAMMES)->orderBy('nom_entrep')->get(['id', 'nom_entrep']),
            'declencheurs' => array_merge(...array_values(Extensions::appeler('facturation.declencheurs')), ...[[]]),
            'devises' => Devise::autorisees(Tenant::current()),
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
            'devise' => ['required', Rule::in(Devise::autorisees(Tenant::current()))],
            'actif' => 'boolean',
            'declencheur' => 'nullable|string|max:80',
            'groupe_taxe' => ['nullable', Rule::in(array_map('strval', array_keys($this->fiscal->groupes(Tenant::current()))))],
            'programme_id' => ['nullable', 'integer', Tenant::exists('entreprises')->whereIn('type', Entreprise::PROGRAMMES)],
        ]);
    }
}
