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
use App\Support\Listes;
use App\Support\Tableau;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Facturation\Models\Tarif;
use Modules\Facturation\Services\DeclarationFiscaleService;
use Modules\Patients\Models\Entreprise;

class TarifController extends Controller
{
    public function __construct(private DeclarationFiscaleService $fiscal) {}

    public function index()
    {
        $declencheurs = array_merge(...array_values(Extensions::appeler('facturation.declencheurs')), ...[[]]);

        return Tableau::de(Tarif::orderBy('categorie')->orderBy('libelle'), 'TARIFS')
            ->chercher('Prestation', 'libelle')
            ->choix('categorie', 'Service', Listes::toutes('facturation.categories'))
            ->choix('etat', 'État', ['actif' => 'Actif', 'desactive' => 'Désactivé'], fn ($q, $etat) => $q->where('actif', $etat === 'actif'))
            ->excel('tarifs', [
                'Prestation' => 'libelle', 'Service' => 'categorie', 'Prix' => fn ($t) => (float) $t->prix, 'Devise' => 'devise',
                'Automatique pour' => fn ($t) => $declencheurs[$t->declencheur] ?? null, 'Actif' => fn ($t) => (bool) $t->actif,
            ])
            ->importer('tarifs')
            ->rendre('Tarifs/Index', 'tarifs', fn () => [
                'categories' => Listes::valeurs('facturation.categories'),
                'groupes' => $this->fiscal->groupes(Tenant::current()),
                'programmes' => Entreprise::whereIn('type', Entreprise::PROGRAMMES)->orderBy('nom_entrep')->get(['id', 'nom_entrep']),
                'declencheurs' => $declencheurs,
                'devises' => Devise::autorisees(Tenant::current()),
            ], 20);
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

    /** Aussi appliquées à l'import Excel. */
    public static function regles(mixed $devise, ?Tarif $tarif = null): array
    {
        return [
            'libelle' => ['required', 'string', 'max:255', Tenant::unique('tarifs', 'libelle')->where('devise', $devise)->withoutTrashed()->ignore($tarif)],
            'categorie' => ['required', Listes::regle('facturation.categories', $tarif?->categorie)],
            'prix' => 'required|numeric|min:0.01|max:99999999',
            'devise' => ['required', Rule::in(Devise::autorisees(Tenant::current()))],
            'actif' => 'boolean',
        ];
    }

    private function valider(Request $request, ?Tarif $tarif = null): array
    {
        return $request->validate([
            ...self::regles($request->input('devise'), $tarif),
            'declencheur' => 'nullable|string|max:80',
            'groupe_taxe' => ['nullable', Rule::in(array_map('strval', array_keys($this->fiscal->groupes(Tenant::current()))))],
            'programme_id' => ['nullable', 'integer', Tenant::exists('entreprises')->whereIn('type', Entreprise::PROGRAMMES)],
        ]);
    }
}
