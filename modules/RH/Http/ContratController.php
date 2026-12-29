<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\RH\Http;

use App\Http\Controllers\Controller;
use App\Support\Listes;
use App\Support\Tableau;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Modules\Administration\Models\Agent;
use Modules\RH\Models\Contrat;

class ContratController extends Controller
{
    public function index()
    {
        return Tableau::de(Contrat::with('agent:id,noms,categorie')->orderByRaw('fin is null')->orderBy('fin')->latest('id'), 'CONTRATS')
            ->chercher('Agent ou fonction', 'agent.noms', 'fonction')
            ->choix('type', 'Contrat', Listes::toutes('rh.contrats'))
            ->choix('etat', 'État', ['en_cours' => 'En cours', 'fini' => 'Terminé'], fn ($q, $etat) => $etat === 'en_cours'
                ? $q->where(fn ($q) => $q->whereNull('fin')->orWhere('fin', '>=', today()->toDateString())) : $q->where('fin', '<', today()->toDateString()))
            ->excel('contrats', [
                'Agent' => 'agent.noms', 'Catégorie' => 'agent.categorie', 'Contrat' => 'type', 'Fonction' => 'fonction', 'Début' => 'debut', 'Fin' => 'fin',
                'Jours de congé par an' => fn ($c) => (int) $c->jours_conge, 'Note' => 'note',
            ])
            ->importer('contrats')
            ->rendre('Contrats/Index', 'contrats', fn () => [
                'a_renouveler' => Contrat::with('agent:id,noms')->whereBetween('fin', [today(), today()->addDays(60)])->orderBy('fin')->get()->map(fn ($c) => ['id' => $c->id, 'agent' => $c->agent?->noms, 'fin' => $c->fin->toDateString()]),
                'sans_contrat' => Agent::whereNotIn('id', Contrat::enCours()->select('agent_id'))->count(),
                'agents' => Agent::orderBy('noms')->get(['id', 'noms'])->map(fn ($a) => ['value' => $a->id, 'label' => $a->noms]),
                'types' => Listes::valeurs('rh.contrats'),
            ], 20);
    }

    public function store(Request $request)
    {
        Contrat::create($this->valider($request));

        return redirect()->back()->with('success', 'Contrat enregistré.');
    }

    public function update(Request $request, Contrat $contrat)
    {
        $contrat->update($this->valider($request, $contrat));

        return redirect()->back()->with('success', 'Contrat modifié.');
    }

    public function destroy(Contrat $contrat)
    {
        $contrat->delete();

        return redirect()->back()->with('success', 'Contrat supprimé.');
    }

    private function valider(Request $request, ?Contrat $contrat = null): array
    {
        return $request->validate(self::regles($contrat), [], ['agent_id' => 'agent', 'jours_conge' => 'jours de congé']);
    }

    /** Aussi appliquées à l'import Excel. */
    public static function regles(?Contrat $contrat = null): array
    {
        return [
            'agent_id' => ['required', 'integer', Tenant::exists('agents')],
            'type' => ['required', Listes::regle('rh.contrats', $contrat?->type)],
            'fonction' => 'required|string|max:255',
            'debut' => 'required|date',
            'fin' => 'nullable|date|after_or_equal:debut',
            'jours_conge' => 'required|integer|min:0|max:365',
            'note' => 'nullable|string|max:500',
        ];
    }
}
