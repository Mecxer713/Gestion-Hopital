<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAgentRequest;
use App\Http\Requests\UpdateAgentRequest;
use App\Models\Agent;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AgentController extends Controller
{
    public function index()
    {
        $items = Agent::latest()->paginate(10);
        return Inertia::render('Agents/Index', ['items' => $items]);
    }

    public function create()
    {
        return Inertia::render('Agents/Create');
    }

    public function store(StoreAgentRequest $request)
    {
        $agent = Agent::create($request->validated());

        // Créer automatiquement un compte utilisateur
        $email = strtolower(str_replace(' ', '.', $agent->noms)) . '@medicare.com';
        
        // Vérifier si l'email existe déjà
        $count = \App\Models\User::where('email', 'like', $email . '%')->count();
        if ($count > 0) {
            $email = strtolower(str_replace(' ', '.', $agent->noms)) . $count . '@medicare.com';
        }

        $user = \App\Models\User::create([
            'name' => $agent->noms,
            'email' => $email,
            'password' => bcrypt('password'), // Mot de passe par défaut
            'proprietaite_id' => $agent->proprietaite_id,
        ]);

        // Assigner un rôle en fonction de la qualification/catégorie si possible
        // Par défaut on peut mettre un rôle basique ou le laisser sans rôle pour que l'admin décide
        if (str_contains(strtolower($agent->qualification), 'infirmi')) {
            $user->assignRole('Infirmier');
        } elseif (str_contains(strtolower($agent->qualification), 'reception')) {
            $user->assignRole('Receptionniste');
        }

        return redirect()->route('agents.index')->with('success', 'Agent créé avec succès. Compte: ' . $email . ' / Mdp: password');
    }

    public function edit(Agent $agent)
    {
        return Inertia::render('Agents/Edit', ['item' => $agent]);
    }

    public function update(UpdateAgentRequest $request, Agent $agent)
    {
        $agent->update($request->validated());
        return redirect()->route('agents.index')->with('success', 'Mis à jour avec succès.');
    }

    public function destroy(Agent $agent)
    {
        $agent->delete();
        return redirect()->route('agents.index')->with('success', 'Supprimé avec succès.');
    }
}
