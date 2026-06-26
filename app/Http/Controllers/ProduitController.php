<?php

namespace App\Http\Controllers;

use App\Models\Produit;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ProduitController extends Controller
{
    public function index()
    {
        $items = Produit::latest()->get();
        return Inertia::render('Produits/Index', ['items' => $items]);
    }

    public function create()
    {
        return Inertia::render('Produits/Create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_prod' => 'required|string',
            'designation_prod' => 'required|string',
            'unite_mesure' => 'required|string',
            'prix_unitaire' => 'required|string',
            'quantite' => 'required|string',
            'date_expiration' => 'required|string',
            'nom_fournisseur' => 'required|string',
            'localisation' => 'required|string',
            'seuil_min' => 'required|string',
            'seuil_max' => 'required|string',
        ]);
        Produit::create($validated);
        return redirect()->route('produits.index')->with('success', 'Créé avec succès.');
    }

    public function edit(Produit $item)
    {
        return Inertia::render('Produits/Edit', ['item' => $item]);
    }

    public function update(Request $request, Produit $item)
    {
        $validated = $request->validate([
            'id_prod' => 'required|string',
            'designation_prod' => 'required|string',
            'unite_mesure' => 'required|string',
            'prix_unitaire' => 'required|string',
            'quantite' => 'required|string',
            'date_expiration' => 'required|string',
            'nom_fournisseur' => 'required|string',
            'localisation' => 'required|string',
            'seuil_min' => 'required|string',
            'seuil_max' => 'required|string',
        ]);
        $item->update($validated);
        return redirect()->route('produits.index')->with('success', 'Mis à jour avec succès.');
    }

    public function destroy(Produit $item)
    {
        $item->delete();
        return redirect()->route('produits.index')->with('success', 'Supprimé avec succès.');
    }
}
