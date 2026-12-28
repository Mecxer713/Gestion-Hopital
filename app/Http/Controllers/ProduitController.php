<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Http\Controllers;

use App\Http\Requests\StoreProduitRequest;
use App\Http\Requests\UpdateProduitRequest;
use App\Models\Produit;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ProduitController extends Controller
{
    public function index()
    {
        $items = Produit::latest()->paginate(10);
        return Inertia::render('Produits/Index', ['items' => $items]);
    }

    public function create()
    {
        return Inertia::render('Produits/Create');
    }

    public function store(StoreProduitRequest $request)
    {
        Produit::create($request->validated());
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
}
