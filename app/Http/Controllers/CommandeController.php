<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CommandeController extends Controller
{
    public function index()
    {
        $commandes = \App\Models\Commande::latest()->paginate(10);
        return Inertia::render('Commandes/Index', [
            'commandes' => $commandes
        ]);
    }

    public function create()
    {
        $produits = \App\Models\Produit::all(['id', 'id_prod', 'designation_prod', 'prix_unitaire', 'unite_mesure']);

        return Inertia::render('Commandes/Create', [
            'produits' => $produits
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'num_cmd' => 'required|string|unique:commandes',
            'date_creation' => 'required|date',
            'num_produit' => 'required|string',
            'nom_produit' => 'required|string',
            'prix_unit' => 'required|integer',
            'qte' => 'required|string',
            'unite_mesure' => 'required|string',
            'prix_total' => 'required|string',
        ]);

        \App\Models\Commande::create($validated);

        return redirect()->route('commandes.index')->with('success', 'Commande créée avec succès.');
    }

    public function edit(\App\Models\Commande $commande)
    {
        $produits = \App\Models\Produit::all(['id', 'id_prod', 'designation_prod', 'prix_unitaire', 'unite_mesure']);

        return Inertia::render('Commandes/Edit', [
            'commande' => $commande,
            'produits' => $produits
        ]);
    }

    public function update(Request $request, \App\Models\Commande $commande)
    {
        $validated = $request->validate([
            'num_cmd' => 'required|string|unique:commandes,num_cmd,' . $commande->id,
            'date_creation' => 'required|date',
            'num_produit' => 'required|string',
            'nom_produit' => 'required|string',
            'prix_unit' => 'required|integer',
            'qte' => 'required|string',
            'unite_mesure' => 'required|string',
            'prix_total' => 'required|string',
        ]);

        $commande->update($validated);

        return redirect()->route('commandes.index')->with('success', 'Commande mise à jour avec succès.');
    }

    public function destroy(\App\Models\Commande $commande)
    {
        $commande->delete();
        return redirect()->route('commandes.index')->with('success', 'Commande supprimée avec succès.');
    }
}
