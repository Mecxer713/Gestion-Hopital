<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\RH\Http;

use App\Http\Controllers\Controller;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Modules\Administration\Models\Agent;
use Modules\RH\Models\Contrat;

class ContratController extends Controller
{
    public function index()
    {
        return Inertia::render('Contrats/Index', [
            'contrats' => Contrat::with('agent:id,noms,categorie')->orderByRaw('fin is null')->orderBy('fin')->latest('id')->paginate(20),
            'a_renouveler' => Contrat::with('agent:id,noms')->whereBetween('fin', [today(), today()->addDays(60)])->orderBy('fin')->get()->map(fn ($c) => ['id' => $c->id, 'agent' => $c->agent?->noms, 'fin' => $c->fin->toDateString()]),
            'sans_contrat' => Agent::whereNotIn('id', Contrat::enCours()->select('agent_id'))->count(),
            'agents' => Agent::orderBy('noms')->get(['id', 'noms'])->map(fn ($a) => ['value' => $a->id, 'label' => $a->noms]),
            'types' => Contrat::TYPES,
        ]);
    }

    public function store(Request $request)
    {
        Contrat::create($this->valider($request));

        return redirect()->back()->with('success', 'Contrat enregistré.');
    }

    public function update(Request $request, Contrat $contrat)
    {
        $contrat->update($this->valider($request));

        return redirect()->back()->with('success', 'Contrat modifié.');
    }

    public function destroy(Contrat $contrat)
    {
        $contrat->delete();

        return redirect()->back()->with('success', 'Contrat supprimé.');
    }

    private function valider(Request $request): array
    {
        return $request->validate([
            'agent_id' => ['required', 'integer', Tenant::exists('agents')],
            'type' => ['required', Rule::in(Contrat::TYPES)],
            'fonction' => 'required|string|max:255',
            'debut' => 'required|date',
            'fin' => 'nullable|date|after_or_equal:debut',
            'jours_conge' => 'required|integer|min:0|max:365',
            'note' => 'nullable|string|max:500',
        ], [], ['agent_id' => 'agent', 'jours_conge' => 'jours de congé']);
    }
}
