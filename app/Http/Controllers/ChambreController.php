<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Chambre;

class ChambreController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $chambres = Chambre::latest()->paginate(10);
        return Inertia::render('Chambres/Index', [
            'chambres' => $chambres
        ]);
    }

    public function create()
    {
        return Inertia::render('Chambres/Create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'localisation' => 'required|string',
            'numero' => 'required|integer|unique:chambres',
            'capacite' => 'required|integer',
            'etat' => 'boolean',
        ]);

        \Chambre::create($validated);

        return redirect()->route('chambres.index')->with('success', 'Chambre créée avec succès.');
    }

    public function edit(\Chambre $chambre)
    {
        return Inertia::render('Chambres/Edit', [
            'chambre' => $chambre
        ]);
    }

    public function update(Request $request, \Chambre $chambre)
    {
        $validated = $request->validate([
            'localisation' => 'required|string',
            'numero' => 'required|integer|unique:chambres,numero,' . $chambre->id,
            'capacite' => 'required|integer',
            'etat' => 'boolean',
        ]);

        $chambre->update($validated);

        return redirect()->route('chambres.index')->with('success', 'Chambre mise à jour avec succès.');
    }

    public function destroy(\Chambre $chambre)
    {
        $chambre->delete();
        return redirect()->route('chambres.index')->with('success', 'Chambre supprimée avec succès.');
    }
}
