<?php

namespace App\Http\Controllers;

use App\Models\Consultation;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ConsultationController extends Controller
{
    public function index()
    {
        $items = Consultation::latest()->get();
        return Inertia::render('Consultations/Index', ['items' => $items]);
    }

    public function create()
    {
        return Inertia::render('Consultations/Create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'numF' => 'required|string',
            'dateCreation' => 'required|string',
            'nomComplet' => 'required|string',
            'age' => 'required|string',
            'adresse' => 'required|string',
            'poids' => 'required|string',
            'temperature' => 'required|string',
            'taille' => 'required|string',
            'observation' => 'required|string',
            'dateProchaine' => 'required|string',
            'numP' => 'required|string',
        ]);
        Consultation::create($validated);
        return redirect()->route('consultations.index')->with('success', 'Créé avec succès.');
    }

    public function edit(Consultation $item)
    {
        return Inertia::render('Consultations/Edit', ['item' => $item]);
    }

    public function update(Request $request, Consultation $item)
    {
        $validated = $request->validate([
            'numF' => 'required|string',
            'dateCreation' => 'required|string',
            'nomComplet' => 'required|string',
            'age' => 'required|string',
            'adresse' => 'required|string',
            'poids' => 'required|string',
            'temperature' => 'required|string',
            'taille' => 'required|string',
            'observation' => 'required|string',
            'dateProchaine' => 'required|string',
            'numP' => 'required|string',
        ]);
        $item->update($validated);
        return redirect()->route('consultations.index')->with('success', 'Mis à jour avec succès.');
    }

    public function destroy(Consultation $item)
    {
        $item->delete();
        return redirect()->route('consultations.index')->with('success', 'Supprimé avec succès.');
    }
}
