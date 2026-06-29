<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;

class ReceptionController extends Controller
{
    public function index()
    {
        $receptions = \App\Models\Reception::latest()->paginate(10);
        return Inertia::render('Receptions/Index', [
            'receptions' => $receptions
        ]);
    }

    public function create()
    {
        // On peut récupérer les commandes pour faciliter la saisie
        $commandes = \App\Models\Commande::latest()->get(['id', 'num_cmd', 'num_produit', 'nom_produit', 'qte', 'unite_mesure', 'prix_unit']);

        return Inertia::render('Receptions/Create', [
            'commandes' => $commandes
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'num_reception' => 'required|integer',
            'num_produit' => 'required|string',
            'nom_produit' => 'required|string',
            'qte_commande' => 'required|string',
            'qte_receptionne' => 'required|string',
            'unite_mesure' => 'required|string',
            'prix_total' => 'required|string',
        ]);

        \App\Models\Reception::create($validated);

        // Mettre à jour l'inventaire du produit
        $produit = \App\Models\Produit::where('id_prod', $request->num_produit)->first();
        if ($produit) {
            $newQuantite = intval($produit->quantite) + intval($request->qte_receptionne);
            $produit->update(['quantite' => strval($newQuantite)]);
        }

        return redirect()->route('receptions.index')->with('success', 'Réception enregistrée et stock mis à jour.');
    }

    public function edit(\App\Models\Reception $reception)
    {
        $commandes = \App\Models\Commande::latest()->get(['id', 'num_cmd', 'num_produit', 'nom_produit', 'qte', 'unite_mesure', 'prix_unit']);

        return Inertia::render('Receptions/Edit', [
            'reception' => $reception,
            'commandes' => $commandes
        ]);
    }

    public function update(Request $request, \App\Models\Reception $reception)
    {
        $validated = $request->validate([
            'num_reception' => 'required|integer',
            'num_produit' => 'required|string',
            'nom_produit' => 'required|string',
            'qte_commande' => 'required|string',
            'qte_receptionne' => 'required|string',
            'unite_mesure' => 'required|string',
            'prix_total' => 'required|string',
        ]);

        // Ajuster le stock si la quantité a changé
        $diff = intval($request->qte_receptionne) - intval($reception->qte_receptionne);
        
        $reception->update($validated);

        if ($diff !== 0) {
            $produit = \App\Models\Produit::where('id_prod', $request->num_produit)->first();
            if ($produit) {
                $newQuantite = intval($produit->quantite) + $diff;
                $produit->update(['quantite' => strval($newQuantite)]);
            }
        }

        return redirect()->route('receptions.index')->with('success', 'Réception mise à jour.');
    }

    public function destroy(\App\Models\Reception $reception)
    {
        // En cas de suppression, on peut déduire du stock
        $produit = \App\Models\Produit::where('id_prod', $reception->num_produit)->first();
        if ($produit) {
            $newQuantite = intval($produit->quantite) - intval($reception->qte_receptionne);
            // On s'assure que le stock ne devienne pas négatif absurdement
            if ($newQuantite < 0) $newQuantite = 0;
            $produit->update(['quantite' => strval($newQuantite)]);
        }

        $reception->delete();
        return redirect()->route('receptions.index')->with('success', 'Réception annulée et stock déduit.');
    }
}
