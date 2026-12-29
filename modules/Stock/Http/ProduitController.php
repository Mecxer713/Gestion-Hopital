<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Stock\Http;

use App\Http\Controllers\Controller;
use App\Support\Devise;
use App\Support\Listes;
use App\Support\Tableau;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Modules\Stock\Http\Requests\StoreProduitRequest;
use Modules\Stock\Http\Requests\UpdateProduitRequest;
use Modules\Stock\Models\Produit;
use Modules\Stock\Services\StockService;

class ProduitController extends Controller
{
    public function index()
    {
        return Tableau::de(Produit::latest()->latest('id'), 'PRODUITS')
            ->chercher('Désignation, code ou fournisseur', 'designation_prod', 'id_prod', 'nom_fournisseur')
            ->choix('nature', 'Nature', Listes::toutes('stock.natures'))
            ->choix('stock', 'Stock', ['bas' => 'Sous le seuil', 'rupture' => 'En rupture', 'perime' => 'Périmé'], fn ($q, $etat) => match ($etat) {
                'bas' => $q->whereRaw("cast(nullif(quantite, '') as decimal(15,2)) <= cast(nullif(seuil_min, '') as decimal(15,2))"),
                'rupture' => $q->whereRaw("cast(nullif(quantite, '') as decimal(15,2)) <= 0"),
                'perime' => $q->whereRaw("cast(nullif(quantite, '') as decimal(15,2)) > 0")->where('date_expiration', '<', today()->toDateString()),
            })
            ->excel('produits', [
                'Code' => 'id_prod', 'Désignation' => 'designation_prod', 'Nature' => 'nature', 'Unité de mesure' => 'unite_mesure', 'Prix unitaire' => fn ($p) => (float) $p->prix_unitaire,
                'Quantité' => fn ($p) => (float) $p->quantite, 'Seuil minimum' => fn ($p) => (float) $p->seuil_min, 'Seuil maximum' => fn ($p) => (float) $p->seuil_max,
                'Péremption' => 'date_expiration', 'Fournisseur' => 'nom_fournisseur', 'Emplacement' => 'localisation',
            ])
            ->importer('produits')
            ->rendre('Produits/Index', 'items', fn () => ['devise' => Devise::parDefaut(Tenant::current())]);
    }

    public function create()
    {
        return Inertia::render('Produits/Create', $this->listes());
    }

    public function store(StoreProduitRequest $request)
    {
        DB::transaction(fn () => Produit::create($request->validated()));

        return redirect()->route('produits.index')->with('success', 'Créé avec succès.');
    }

    public function edit(Produit $produit)
    {
        return Inertia::render('Produits/Edit', ['item' => $produit, ...$this->listes()]);
    }

    public function update(UpdateProduitRequest $request, Produit $produit)
    {
        $produit->update($request->validated());

        return redirect()->route('produits.index')->with('success', 'Mis à jour avec succès.');
    }

    public function destroy(Produit $produit)
    {
        $produit->delete();

        return redirect()->route('produits.index')->with('success', 'Supprimé avec succès.');
    }

    private function listes(): array
    {
        return ['natures' => Listes::valeurs('stock.natures'), 'unites' => Listes::valeurs('stock.unites')];
    }

    /** Lots et mouvements d'un produit, avec la saisie d'inventaire. */
    public function stock(Produit $produit)
    {
        return Inertia::render('Produits/Stock', [
            'produit' => $produit,
            'lots' => $produit->lots()->where('quantite', '>', 0)->orderBy('date_peremption')->orderBy('id')->get(),
            'mouvements' => $produit->mouvements()->with('lot:id,numero_lot', 'user:id,name')->latest('id')->limit(50)->get(),
        ]);
    }

    public function inventaire(Request $request, Produit $produit, StockService $stock)
    {
        $data = $request->validate([
            'motif' => 'required|string|max:255',
            'comptes' => 'array',
            'comptes.*' => 'required|integer|min:0|max:9999999',
            'nouveau.quantite' => 'nullable|integer|min:1|max:9999999',
            'nouveau.numero_lot' => 'nullable|string|max:255',
            'nouveau.date_peremption' => 'nullable|date',
        ], [], ['comptes.*' => 'quantité comptée']);

        DB::transaction(function () use ($stock, $produit, $data) {
            $stock->inventorier($produit, $data['comptes'] ?? [], $data['motif']);

            if ($quantite = $data['nouveau']['quantite'] ?? null) {
                $stock->entrer($produit, (int) $quantite, $data['nouveau']['numero_lot'] ?? null, $data['nouveau']['date_peremption'] ?? null, $data['motif'], type: 'Inventaire');
            }
        });

        return redirect()->back()->with('success', 'Inventaire enregistré.');
    }
}
