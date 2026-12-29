<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Administration\Http;

use App\Http\Controllers\Controller;
use App\Support\Listes;
use App\Support\Tableau;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Modules\Administration\Http\Requests\StoreAgentRequest;
use Modules\Administration\Http\Requests\UpdateAgentRequest;
use Modules\Administration\Models\Agent;
use Modules\Administration\Services\AgentService;

class AgentController extends Controller
{
    /** Catégories professionnelles. Toutes, sauf « Autre », portent le nom d'un rôle. */
    const CATEGORIES = ['Médecin', 'Infirmier', 'Réceptionniste', 'Comptable', 'Pharmacien', 'Technicien de laboratoire', 'Radiologue', 'Responsable RH', 'Autre'];

    public function index()
    {
        return Tableau::de(Agent::latest()->latest('id'), 'AGENTS')
            ->chercher('Nom, téléphone ou qualification', 'noms', 'telephone', 'qualification')
            ->choix('categorie', 'Catégorie', Listes::toutes('administration.agents'))
            ->dates('dateCreation', 'Embauche')
            ->excel('agents', [
                'Nom complet' => 'noms', 'Catégorie' => 'categorie', 'Qualification' => 'qualification', 'Téléphone' => 'telephone', 'Adresse' => 'adresse', 'État civil' => 'etatcivil',
                'Enfants' => fn ($a) => (int) $a->nombreEnfant, 'Embauche' => 'dateCreation', 'Compte utilisateur' => fn ($a) => $a->user_id !== null,
            ])
            ->importer('agents')
            ->rendre('Agents/Index', 'items');
    }

    public function create()
    {
        return Inertia::render('Agents/Create', $this->listes());
    }

    public function store(StoreAgentRequest $request, AgentService $agents)
    {
        // Mot de passe aléatoire, affiché une seule fois à l'administrateur.
        $motDePasse = Str::password(14, symbols: false);
        $user = $agents->creer($request->validated(), $request->user(), $motDePasse)->user;

        return redirect()->route('agents.index')
            ->with('success', $user->roles->isEmpty()
                ? 'Agent créé. Un administrateur doit lui attribuer un rôle dans « Utilisateurs ».'
                : 'Agent créé avec succès.')
            ->with('identifiants', ['email' => $user->email, 'mot_de_passe' => $motDePasse]);
    }

    private function listes(): array
    {
        return ['categories' => Listes::valeurs('administration.agents'), 'etats_civils' => Listes::valeurs('administration.etats_civils')];
    }

    public function edit(Agent $agent)
    {
        return Inertia::render('Agents/Edit', ['item' => $agent, ...$this->listes()]);
    }

    public function update(UpdateAgentRequest $request, Agent $agent)
    {
        $agent->update($request->validated());
        return redirect()->route('agents.index')->with('success', 'Mis à jour avec succès.');
    }

    public function destroy(Agent $agent)
    {
        if ($agent->user_id === auth()->id()) {
            return redirect()->route('agents.index')->with('error', 'Vous ne pouvez pas supprimer votre propre fiche agent.');
        }

        DB::transaction(function () use ($agent) {
            // Un agent parti ne doit plus pouvoir se connecter. Le compte est neutralisé
            // et non supprimé, car ses rendez-vous y sont rattachés.
            if ($user = $agent->user) {
                $user->syncRoles([]);
                $user->forceFill([
                    'password' => Str::password(40),
                    'remember_token' => Str::random(60),
                    'proprietaite_id' => null,
                ])->save();
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            $agent->delete();
        });

        return redirect()->route('agents.index')->with('success', 'Supprimé avec succès.');
    }
}
