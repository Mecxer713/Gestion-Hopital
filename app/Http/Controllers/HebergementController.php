<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use Inertia\Inertia;
use App\Models\Hebergement;
use App\Models\Fiche;
use App\Models\Chambre;

class HebergementController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $hebergements = Hebergement::latest()->paginate(10);
        return Inertia::render('Hebergements/Index', [
            'hebergements' => $hebergements
        ]);
    }

    public function create()
    {
        // On récupère les fiches (pour avoir les infos patients) et les chambres disponibles
        $fiches = Fiche::latest()->get(['id', 'numF', 'nomComplet']);
        $chambres = Chambre::where('etat', false)->get(['id', 'numero', 'localisation', 'capacite']);
        
        return Inertia::render('Hebergements/Create', [
            'fiches' => $fiches,
            'chambres' => $chambres
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'dateCreation' => 'required|date',
            'numF' => 'required|string',
            'nomComplet' => 'required|string',
            'numero' => 'required|string',
            'localisation' => 'required|string',
            'motif' => 'required|string',
            'chambre_id' => 'nullable|integer', // Optional logic to link to chambre id if we want
        ]);

        Hebergement::create($validated);

        // Si on a l'ID de la chambre, on la marque comme occupée
        if ($request->has('chambre_id') && $request->chambre_id) {
            $chambre = Chambre::find($request->chambre_id);
            if ($chambre) {
                $chambre->update(['etat' => true]);
            }
        }

        return redirect()->route('hebergements.index')->with('success', 'Hébergement créé avec succès.');
    }

    public function edit(Hebergement $hebergement)
    {
        $fiches = Fiche::latest()->get(['id', 'numF', 'nomComplet']);
        // Ici on prend aussi les chambres occupées (au moins celle de l'hébergement) ou on laisse textuel
        $chambres = Chambre::all(['id', 'numero', 'localisation', 'capacite', 'etat']);

        return Inertia::render('Hebergements/Edit', [
            'hebergement' => $hebergement,
            'fiches' => $fiches,
            'chambres' => $chambres
        ]);
    }

    public function update(Request $request, Hebergement $hebergement)
    {
        $validated = $request->validate([
            'dateCreation' => 'required|date',
            'numF' => 'required|string',
            'nomComplet' => 'required|string',
            'numero' => 'required|string',
            'localisation' => 'required|string',
            'motif' => 'required|string',
        ]);

        $hebergement->update($validated);

        return redirect()->route('hebergements.index')->with('success', 'Hébergement mis à jour avec succès.');
    }

    public function destroy(Hebergement $hebergement)
    {
        // Note: On pourrait libérer la chambre ici si on stockait son ID
        $hebergement->delete();
        return redirect()->route('hebergements.index')->with('success', 'Hébergement supprimé avec succès.');
    }
}
