<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AgentController extends Controller
{
    public function index()
    {
        $items = Agent::latest()->get();
        return Inertia::render('Agents/Index', ['items' => $items]);
    }

    public function create()
    {
        return Inertia::render('Agents/Create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'dateCreation' => 'required|string',
            'noms' => 'required|string',
            'telephone' => 'required|string',
            'adresse' => 'required|string',
            'categorie' => 'required|string',
            'qualification' => 'required|string',
            'etatcivil' => 'required|string',
            'nombreEnfant' => 'required|string',
        ]);
        Agent::create($validated);
        return redirect()->route('agents.index')->with('success', 'Créé avec succès.');
    }

    public function edit(Agent $item)
    {
        return Inertia::render('Agents/Edit', ['item' => $item]);
    }

    public function update(Request $request, Agent $item)
    {
        $validated = $request->validate([
            'dateCreation' => 'required|string',
            'noms' => 'required|string',
            'telephone' => 'required|string',
            'adresse' => 'required|string',
            'categorie' => 'required|string',
            'qualification' => 'required|string',
            'etatcivil' => 'required|string',
            'nombreEnfant' => 'required|string',
        ]);
        $item->update($validated);
        return redirect()->route('agents.index')->with('success', 'Mis à jour avec succès.');
    }

    public function destroy(Agent $item)
    {
        $item->delete();
        return redirect()->route('agents.index')->with('success', 'Supprimé avec succès.');
    }
}
