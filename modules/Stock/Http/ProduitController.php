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
    public function index(Request $request)
    {
        $terme = trim((string) $request->input('search'));

        return Inertia::render('Produits/Index', [
            'items' => Produit::latest()
                ->when($terme !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->whereLike('designation_prod', "%{$terme}%")->orWhereLike('id_prod', "%{$terme}%")))
                ->paginate(10)->withQueryString(),
            'devise' => Devise::parDefaut(Tenant::current()),
            'filters' => $request->only('search'),
        ]);
    }

    public function create()
    {
        return Inertia::render('Produits/Create');
    }

    public function store(StoreProduitRequest $request)
    {
        DB::transaction(fn () => Produit::create($request->validated()));

        return redirect()->route('produits.index')->with('success', 'Créé avec succès.');
    }

    public function edit(Produit $produit)
    {
        return Inertia::render('Produits/Edit', ['item' => $produit]);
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
