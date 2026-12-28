<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Administration\Http;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LicenseService;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Modules\Administration\Http\Requests\StoreAgentRequest;
use Modules\Administration\Http\Requests\UpdateAgentRequest;
use Modules\Administration\Models\Agent;
use Modules\Administration\Services\AttributionService;
use Spatie\Permission\Models\Role;

class AgentController extends Controller
{
    /** Catégories professionnelles. Toutes, sauf « Autre », portent le nom d'un rôle. */
    private const CATEGORIES = ['Médecin', 'Infirmier', 'Réceptionniste', 'Comptable', 'Pharmacien', 'Technicien de laboratoire', 'Radiologue', 'Responsable RH', 'Autre'];

    public function index()
    {
        $items = Agent::latest()->paginate(10);
        return Inertia::render('Agents/Index', ['items' => $items]);
    }

    public function create()
    {
        return Inertia::render('Agents/Create', ['categories' => self::CATEGORIES]);
    }

    public function store(StoreAgentRequest $request, LicenseService $licences)
    {
        // Mot de passe aléatoire, affiché une seule fois à l'administrateur.
        $motDePasse = Str::password(14, symbols: false);

        $user = DB::transaction(function () use ($request, $motDePasse, $licences) {
            $licences->exigerPlaceUtilisateur(Tenant::current());
            $agent = Agent::create($request->safe()->except('email'));

            $user = User::create([
                'name' => $agent->noms,
                'email' => $request->validated('email'),
                'password' => $motDePasse,
                'proprietaite_id' => $agent->proprietaite_id,
            ]);

            // Le rôle se donne avec le droit de donner des rôles : créer une fiche ne suffit pas.
            $role = Role::where('name', $agent->categorie)->whereNull('proprietaite_id')->whereNotIn('name', ['SuperAdmin', 'Admin'])->first();
            if ($role && $request->user()->can('UTILISATEURS:UPDATE') && app(AttributionService::class)->peutDonner($request->user(), $role, $agent->proprietaite_id)) {
                $user->assignRole($role);
            }

            $agent->update(['user_id' => $user->id]);

            return $user;
        });

        return redirect()->route('agents.index')
            ->with('success', $user->roles->isEmpty()
                ? 'Agent créé. Un administrateur doit lui attribuer un rôle dans « Utilisateurs ».'
                : 'Agent créé avec succès.')
            ->with('identifiants', ['email' => $user->email, 'mot_de_passe' => $motDePasse]);
    }

    public function edit(Agent $agent)
    {
        return Inertia::render('Agents/Edit', ['item' => $agent, 'categories' => self::CATEGORIES]);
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
