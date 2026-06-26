<?php

namespace App\Http\Controllers;

use App\Models\Commande;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CommandeController extends Controller
{
    public function index()
    {
        $items = Commande::latest()->get();
        return Inertia::render('Commandes/Index', ['items' => $items]);
    }

    public function create()
    {
        return Inertia::render('Commandes/Create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'num_cmd' => 'required|string',
            'date_creation' => 'required|string',
            'num_produit' => 'required|string',
            'nom_produit' => 'required|string',
            'prix_unit' => 'required|string',
            'qte' => 'required|string',
            'unite_mesure' => 'required|string',
            'prix_total' => 'required|string',
        ]);
        Commande::create($validated);
        return redirect()->route('commandes.index')->with('success', 'Créé avec succès.');
    }

    public function edit(Commande $item)
    {
        return Inertia::render('Commandes/Edit', ['item' => $item]);
    }

    public function update(Request $request, Commande $item)
    {
        $validated = $request->validate([
            'num_cmd' => 'required|string',
            'date_creation' => 'required|string',
            'num_produit' => 'required|string',
            'nom_produit' => 'required|string',
            'prix_unit' => 'required|string',
            'qte' => 'required|string',
            'unite_mesure' => 'required|string',
            'prix_total' => 'required|string',
        ]);
        $item->update($validated);
        return redirect()->route('commandes.index')->with('success', 'Mis à jour avec succès.');
    }

    public function destroy(Commande $item)
    {
        $item->delete();
        return redirect()->route('commandes.index')->with('success', 'Supprimé avec succès.');
    }
}
