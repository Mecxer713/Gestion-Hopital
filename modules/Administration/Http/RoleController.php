<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Administration\Http;

use App\Droits\Droits;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Modules\Administration\Services\AttributionService;
use Spatie\Permission\Models\Role;

/** Rôles de l'hôpital : ceux du logiciel, réglables, et ceux qu'il crée lui-même. */
class RoleController extends Controller
{
    public function __construct(private Droits $droits, private AttributionService $attribution) {}

    public function index()
    {
        $hopital = Tenant::id();
        $personnes = DB::table('model_has_roles')->join('users', 'users.id', '=', 'model_id')->where('proprietaite_id', $hopital)->groupBy('role_id')
            ->selectRaw('role_id, count(*) as total')->pluck('total', 'role_id');

        return Inertia::render('Roles/Index', [
            'roles' => $this->attribution->roles($hopital)->map(fn (Role $r) => [
                'id' => $r->id, 'nom' => $r->libelle ?? $r->name, 'cree' => $r->proprietaite_id !== null,
                'description' => $r->description ?? Droits::ROLES[$r->name] ?? '',
                'droits' => count($this->droits->duRole($r, $hopital)), 'personnes' => (int) ($personnes[$r->id] ?? 0),
                'regle' => DB::table('droits_accordes')->where(['proprietaite_id' => $hopital, 'role_id' => $r->id])->exists(),
            ])->values(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->valider($request) + $request->validate(['modele_id' => 'nullable|integer']);
        $hopital = Tenant::id();
        $modele = empty($data['modele_id']) ? null : $this->trouver((int) $data['modele_id']);

        $role = Role::create(['name' => "{$hopital}:{$data['libelle']}", 'guard_name' => 'web', 'proprietaite_id' => $hopital, 'libelle' => $data['libelle'], 'description' => $data['description'] ?? null]);
        if ($modele) {
            $codes = $this->attribution->accordables($request->user(), $this->droits->duRole($modele, $hopital));
            $this->droits->regler($hopital, ['role_id' => $role->id], [], $codes);
        }
        activity()->performedOn($role)->log("Rôle créé : {$data['libelle']}");

        return redirect()->route('roles.show', $role)->with('success', 'Rôle créé. Choisissez maintenant ses droits.');
    }

    public function show(Request $request, int $role)
    {
        $role = $this->trouver($role);

        return Inertia::render('Roles/Droits', [
            'cible' => ['type' => 'role', 'id' => $role->id, 'nom' => $role->libelle ?? $role->name, 'description' => $role->description ?? Droits::ROLES[$role->name] ?? '', 'cree' => $role->proprietaite_id !== null],
            'codes' => $this->droits->duRole($role, Tenant::id()),
            'depart' => $role->proprietaite_id ? [] : $this->droits->deDepart($role->name),
            ...$this->catalogue($request->user()),
        ]);
    }

    public function update(Request $request, int $role)
    {
        $role = $this->trouver($role);
        $data = $request->validate(['codes' => 'present|array', 'codes.*' => 'string|max:80']) + ($role->proprietaite_id ? $this->valider($request, $role) : []);
        if (isset($data['libelle'])) {
            $role->update(['name' => "{$role->proprietaite_id}:{$data['libelle']}", 'libelle' => $data['libelle'], 'description' => $data['description'] ?? null]);
        }

        $hopital = Tenant::id();
        $avant = $this->droits->duRole($role, $hopital);
        $depart = $role->proprietaite_id ? [] : $this->droits->deDepart($role->name);
        $this->appliquer($request->user(), $hopital, ['role_id' => $role->id], $depart, $avant, $data['codes']);
        $this->noter($role, 'Droits du rôle modifiés : '.($role->libelle ?? $role->name), $avant, $this->droits->duRole($role, $hopital));

        return redirect()->back()->with('success', 'Droits enregistrés. Ils s\'appliquent dès la prochaine page ouverte.');
    }

    /** Rend à un rôle du logiciel ses droits de départ. */
    public function depart(Request $request, int $role)
    {
        $role = $this->trouver($role);
        abort_if($role->proprietaite_id !== null, 404);
        $avant = $this->droits->duRole($role, Tenant::id());
        $this->appliquer($request->user(), Tenant::id(), ['role_id' => $role->id], $depart = $this->droits->deDepart($role->name), $avant, $depart);
        $this->noter($role, "Droits de départ rétablis : {$role->name}", $avant, $this->droits->duRole($role, Tenant::id()));

        return redirect()->back()->with('success', 'Droits de départ rétablis.');
    }

    public function destroy(int $role)
    {
        $role = $this->trouver($role);
        if ($role->proprietaite_id === null) {
            return redirect()->back()->with('error', 'Un rôle livré avec le logiciel ne se supprime pas. Réglez ses droits.');
        }
        if ($role->users()->exists()) {
            return redirect()->back()->with('error', 'Ce rôle est encore attribué. Changez d\'abord le rôle de ces personnes.');
        }
        activity()->performedOn($role)->log("Rôle supprimé : {$role->libelle}");
        $role->delete();

        return redirect()->route('roles.index')->with('success', 'Rôle supprimé.');
    }

    /** Droits d'une seule personne, en plus ou en moins de ceux de ses rôles. */
    public function personne(Request $request, User $user)
    {
        $this->attribution->exigerCible($request->user(), $user);

        return Inertia::render('Roles/Droits', [
            'cible' => ['type' => 'personne', 'id' => $user->id, 'nom' => $user->name, 'description' => 'Rôles : '.($user->roles->map(fn ($r) => $r->libelle ?? $r->name)->join(', ') ?: 'aucun')],
            'codes' => $this->droits->pour($user),
            'depart' => $this->desRoles($user),
            ...$this->catalogue($request->user()),
        ]);
    }

    public function reglerPersonne(Request $request, User $user)
    {
        $this->attribution->exigerCible($request->user(), $user);
        $codes = $request->validate(['codes' => 'present|array', 'codes.*' => 'string|max:80'])['codes'];
        $avant = $this->droits->pour($user);
        $this->appliquer($request->user(), (int) $user->proprietaite_id, ['user_id' => $user->id], $this->desRoles($user), $avant, $codes);
        $this->noter($user, "Droits personnels modifiés : {$user->name}", $avant, $this->droits->pour($user));

        return redirect()->back()->with('success', 'Droits enregistrés.');
    }

    private function desRoles(User $user): array
    {
        return $user->roles->flatMap(fn ($r) => $this->droits->duRole($r, (int) $user->proprietaite_id))->unique()->values()->all();
    }

    /** Un droit que la personne ne détient pas elle-même reste comme il était. */
    private function appliquer(User $auteur, int $hopital, array $cible, array $depart, array $avant, array $voulus): void
    {
        $accordables = $this->attribution->accordables($auteur, $this->droits->codes());
        $this->droits->regler($hopital, $cible, $depart, [...array_intersect($voulus, $accordables), ...array_diff($avant, $accordables)]);
    }

    private function noter(object $sujet, string $texte, array $avant, array $apres): void
    {
        $ecart = ['ajoutes' => array_values(array_diff($apres, $avant)), 'retires' => array_values(array_diff($avant, $apres))];
        if (array_filter($ecart)) {
            activity()->performedOn($sujet)->withProperties($ecart)->log($texte);
        }
    }

    private function catalogue(User $auteur): array
    {
        return [
            'modules' => collect($this->droits->reglables())->map(fn (array $r, string $code) => [
                'code' => $code, 'libelle' => $r['libelle'], 'module' => $r['module'], 'clinique' => $r['clinique'],
                'actions' => collect($r['actions'])->map(fn (array $a, string $action) => ['code' => "{$code}:{$action}", 'libelle' => $a['libelle']])->values(),
            ])->groupBy('module'),
            'accordables' => $this->attribution->accordables($auteur, $this->droits->codes()),
        ];
    }

    private function trouver(int $id): Role
    {
        return $this->attribution->roles(Tenant::id())->firstWhere('id', $id) ?? abort(404);
    }

    private function valider(Request $request, ?Role $sauf = null): array
    {
        $data = $request->validate(['libelle' => 'required|string|max:60', 'description' => 'nullable|string|max:255'], [], ['libelle' => 'nom']);
        $pris = $this->attribution->roles(Tenant::id())->where('id', '!=', $sauf?->id)
            ->contains(fn (Role $r) => mb_strtolower($r->libelle ?? $r->name) === mb_strtolower($data['libelle']));
        if ($pris || mb_strtolower($data['libelle']) === 'superadmin') {
            throw ValidationException::withMessages(['libelle' => 'Un rôle porte déjà ce nom.']);
        }

        return $data;
    }
}
