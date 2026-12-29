<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Administration\Http;

use App\Http\Controllers\Controller;
use App\Models\Proprietaite;
use App\Models\Service;
use App\Models\User;
use App\Support\Tableau;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Modules\Administration\Services\AttributionService;

class PlatformController extends Controller
{
    /**
     * Liste tous les hôpitaux (SuperAdmin uniquement).
     */
    public function index()
    {
        return Tableau::de(Proprietaite::with('activeLicense')->withCount('users')->latest()->latest('id'), 'HOPITAUX')
            ->chercher('Nom, adresse, téléphone ou e-mail', 'nom_firme', 'adresse', 'telephone', 'email')
            ->choix('licence', 'Licence', ['oui' => 'Active', 'non' => 'Sans licence active'], fn ($q, $l) => $l === 'oui' ? $q->whereHas('activeLicense') : $q->whereDoesntHave('activeLicense'))
            ->excel('hopitaux', [
                'Hôpital' => 'nom_firme', 'Adresse' => 'adresse', 'Téléphone' => 'telephone', 'E-mail' => 'email', 'Utilisateurs' => 'users_count',
                'Licence' => fn ($h) => $h->activeLicense?->status ?? 'Aucune', 'Expire le' => 'activeLicense.expires_at',
            ])
            ->rendre('Platform/Hospitals/Index', 'hospitals', par: 20);
    }

    /**
     * Génère/met à jour la licence d'un hôpital.
     */
    public function generateLicense(Request $request, Proprietaite $hospital, \App\Services\LicenseService $licenseService)
    {
        $request->validate([
            'license_status' => 'required|in:active,expired,suspended,revoked',
            'expires_at'     => 'required|date',
            'max_users'      => 'required|integer|min:1',
            'max_patients'   => 'required|integer|min:1',
        ]);

        $license = $licenseService->generateLicense(
            $request->max_users,
            $request->max_patients,
            \Carbon\Carbon::parse($request->expires_at)
        );
        $license->status = $request->license_status;
        $license->save();

        if ($request->license_status === 'active') {
            $licenseService->activateLicense($hospital, $license->key);
        } else {
            $license->update(['proprietaite_id' => $hospital->id]);
        }

        return redirect()->back()->with('success', 'Licence générée et associée. Clé : ' . $license->key);
    }

    /**
     * Crée un hôpital (SuperAdmin uniquement).
     */
    public function storeHospital(Request $request)
    {
        $validated = $request->validate([
            'nom_firme' => 'required|string|max:255',
            'adresse'   => 'nullable|string|max:500',
            'telephone' => 'nullable|string|max:50',
            'email'     => 'nullable|email|max:255',
        ]);

        $validated['logo'] = 'default.png';
        $validated['dateCreation'] = now();

        Proprietaite::create($validated);

        return redirect()->back()->with('success', 'Nouvel hôpital créé avec succès.');
    }

    /**
     * Met à jour les informations d'un hôpital (Admin de l'hôpital + SuperAdmin).
     */
    public function updateHospital(Request $request)
    {
        $user = $request->user();

        // SuperAdmin peut cibler un hôpital spécifique via query param
        if ($user->hasRole('SuperAdmin') && $request->has('hospital_id')) {
            $hospital = Proprietaite::findOrFail($request->hospital_id);
        } else {
            // Admin = son propre hôpital
            abort_unless($user->proprietaite_id, 403, "Aucun hôpital associé à votre compte.");
            $hospital = $user->proprietaite;
        }

        $validated = $request->validate([
            'nom_firme' => 'required|string|max:255',
            'adresse'   => 'nullable|string|max:500',
            'telephone' => 'nullable|string|max:50',
            'logo'      => 'nullable|image|mimes:jpg,jpeg,png,gif|max:2048',
        ]);

        // Upload logo
        if ($request->hasFile('logo')) {
            // Supprimer l'ancien logo si pas le logo par défaut
            if ($hospital->logo && $hospital->logo !== 'default.png') {
                Storage::disk('public')->delete($hospital->logo);
            }
            $path = $request->file('logo')->store('logos', 'public');
            $validated['logo'] = $path;
        }

        $hospital->update($validated);

        return redirect()->back()->with('success', 'Informations de l\'hôpital mises à jour avec succès.');
    }

    /**
     * Supprime le logo d'un hôpital (remet le logo par défaut).
     */
    public function destroyLogo(Request $request)
    {
        $user = $request->user();

        $hospital = $user->hasRole('SuperAdmin') && $request->has('hospital_id')
            ? Proprietaite::findOrFail($request->hospital_id)
            : $user->proprietaite;

        abort_unless($hospital, 403);

        if ($hospital->logo && $hospital->logo !== 'default.png') {
            Storage::disk('public')->delete($hospital->logo);
            $hospital->update(['logo' => 'default.png']);
        }

        return redirect()->back()->with('success', 'Logo supprimé. Le logo par défaut sera utilisé.');
    }

    /**
     * Gestion des utilisateurs d'un hôpital (SuperAdmin: sélection d'hôpital / Admin: son hôpital).
     */
    public function users(Request $request)
    {
        $user = $request->user();

        // SuperAdmin peut filtrer par hôpital
        $selectedHospitalId = null;
        $hospitals = collect();

        if ($user->hasRole('SuperAdmin')) {
            $hospitals = Proprietaite::orderBy('nom_firme')->get(['id', 'nom_firme', 'logo']);
            $selectedHospitalId = $request->get('hospital_id', $hospitals->first()?->id);
            $query = User::with('roles', 'services:id,nom')
                ->when($selectedHospitalId, fn($q) => $q->where('proprietaite_id', $selectedHospitalId));
        } else {
            // Admin: seulement les utilisateurs de son hôpital
            $selectedHospitalId = $user->proprietaite_id;
            $query = User::with('roles', 'services:id,nom')
                ->where('proprietaite_id', $user->proprietaite_id)
                ->whereDoesntHave('roles', fn($q) => $q->where('name', 'SuperAdmin'));
        }

        $attribution = app(AttributionService::class);
        $hopital = (int) $selectedHospitalId ?: null;
        $roles = $attribution->roles($hopital)->map(fn ($r) => ['nom' => $r->name, 'libelle' => $r->libelle ?? $r->name, 'permis' => $attribution->peutDonner($user, $r, $hopital)])->values();

        $tableau = Tableau::de($query->latest()->latest('id'), 'UTILISATEURS')
            ->chercher('Nom ou e-mail', 'name', 'email')
            ->choix('role', 'Rôle', $roles->pluck('libelle', 'nom')->all(), fn ($q, $nom) => $q->whereHas('roles', fn ($q) => $q->where('name', $nom)))
            ->excel('utilisateurs', [
                'Nom' => 'name', 'E-mail' => 'email', 'Rôles' => fn ($u) => $u->roles->map(fn ($r) => $r->libelle ?? $r->name)->join(', '), 'Services' => fn ($u) => $u->services->pluck('nom')->join(', '), 'Créé le' => 'created_at',
            ]);

        return $tableau->rendre('Platform/Users/Index', 'users', fn () => [
            'hospitals'         => $hospitals,
            'selectedHospitalId'=> (int) $selectedHospitalId,
            'roles'             => $user->hasRole('SuperAdmin') ? $roles->prepend(['nom' => 'SuperAdmin', 'libelle' => 'SuperAdmin', 'permis' => true]) : $roles,
            'services'          => $hopital ? Service::withoutGlobalScopes()->where(['proprietaite_id' => $hopital, 'deleted_at' => null])->orderBy('nom')->get(['id', 'nom']) : [],
            'isSuperAdmin'      => $user->hasRole('SuperAdmin'),
        ], 20);
    }

    /** Rôles et services d'une personne. Elle peut en avoir plusieurs. */
    public function updateUserRole(Request $request, User $user, AttributionService $attribution)
    {
        $auteur = $request->user();
        $attribution->exigerCible($auteur, $user);
        $data = $request->validate([
            'role' => 'required_without:roles|string',
            'roles' => 'array',
            'roles.*' => 'string',
            'services' => 'sometimes|array',
            'services.*' => ['integer', Rule::exists('services', 'id')->where('proprietaite_id', $user->proprietaite_id)->whereNull('deleted_at')],
        ]);

        $connus = $attribution->roles($user->proprietaite_id)->keyBy('name');
        $voulus = collect($data['roles'] ?? [$data['role']])->unique()->values();
        $avant = $user->roles->pluck('name');
        foreach ($voulus->diff($avant)->merge($avant->diff($voulus)) as $nom) {
            $permis = $nom === 'SuperAdmin' ? $auteur->hasRole('SuperAdmin') : isset($connus[$nom]) && $attribution->peutDonner($auteur, $connus[$nom], $user->proprietaite_id);
            abort_unless($permis, 403, 'Vous ne pouvez pas attribuer ou retirer ce rôle.');
        }

        $user->syncRoles($voulus->all());
        if (isset($data['services'])) {
            $user->services()->sync($data['services']);
        }
        activity()->performedOn($user)->withProperties(['roles' => $voulus, 'services' => $data['services'] ?? null])->log("Rôles modifiés : {$user->name}");

        return redirect()->back()->with('success', 'Rôles et services enregistrés.');
    }
}
