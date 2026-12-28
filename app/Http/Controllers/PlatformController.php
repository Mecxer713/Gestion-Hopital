<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Http\Controllers;

use App\Models\Proprietaite;
use App\Models\License;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Illuminate\Support\Str;

class PlatformController extends Controller
{
    /**
     * Liste tous les hôpitaux (SuperAdmin uniquement).
     */
    public function index()
    {
        $hospitals = Proprietaite::with('activeLicense')
            ->withCount('users')
            ->latest()
            ->paginate(15);

        return Inertia::render('Platform/Hospitals/Index', [
            'hospitals' => $hospitals,
        ]);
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
        $user = $request->user();
        abort_unless($user->hasRole('SuperAdmin'), 403);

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

        // Seuls Admin et SuperAdmin peuvent modifier
        abort_unless($user->hasRole(['Admin', 'SuperAdmin']), 403);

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
        abort_unless($user->hasRole(['Admin', 'SuperAdmin']), 403);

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
        abort_unless($user->hasRole(['Admin', 'SuperAdmin']), 403);

        // SuperAdmin peut filtrer par hôpital
        $selectedHospitalId = null;
        $hospitals = collect();

        if ($user->hasRole('SuperAdmin')) {
            $hospitals = Proprietaite::orderBy('nom_firme')->get(['id', 'nom_firme', 'logo']);
            $selectedHospitalId = $request->get('hospital_id', $hospitals->first()?->id);
            $query = \App\Models\User::with('roles')
                ->when($selectedHospitalId, fn($q) => $q->where('proprietaite_id', $selectedHospitalId));
        } else {
            // Admin: seulement les utilisateurs de son hôpital
            $selectedHospitalId = $user->proprietaite_id;
            $query = \App\Models\User::with('roles')
                ->where('proprietaite_id', $user->proprietaite_id)
                ->whereDoesntHave('roles', fn($q) => $q->where('name', 'SuperAdmin'));
        }

        $users = $query->latest()->paginate(15)->withQueryString();

        // Rôles disponibles selon le contexte
        $availableRoles = $user->hasRole('SuperAdmin')
            ? ['SuperAdmin', 'Admin', 'Médecin', 'Infirmier', 'Réceptionniste', 'Comptable', 'Pharmacien']
            : ['Admin', 'Médecin', 'Infirmier', 'Réceptionniste', 'Comptable', 'Pharmacien'];

        return Inertia::render('Platform/Users/Index', [
            'users'             => $users,
            'hospitals'         => $hospitals,
            'selectedHospitalId'=> (int) $selectedHospitalId,
            'availableRoles'    => $availableRoles,
            'isSuperAdmin'      => $user->hasRole('SuperAdmin'),
        ]);
    }

    /**
     * Met à jour le rôle d'un utilisateur.
     */
    public function updateUserRole(Request $request, \App\Models\User $user)
    {
        $targetUser = $user;
        $currentUser = $request->user();
        abort_unless($currentUser->hasRole(['Admin', 'SuperAdmin']), 403);

        // Évite de se retirer soi-même ses droits par erreur
        abort_if($targetUser->is($currentUser), 403, 'Vous ne pouvez pas modifier votre propre rôle.');

        // Admin ne peut modifier que les utilisateurs de son hôpital
        if (! $currentUser->hasRole('SuperAdmin')) {
            abort_if($targetUser->hasRole('SuperAdmin'), 403);
            abort_unless($currentUser->proprietaite_id && $targetUser->proprietaite_id === $currentUser->proprietaite_id, 403);
            // Admin ne peut pas assigner SuperAdmin
            abort_if($request->role === 'SuperAdmin', 403);
        }

        $request->validate([
            'role' => 'required|string|in:SuperAdmin,Admin,Médecin,Infirmier,Réceptionniste,Comptable,Pharmacien',
        ]);

        $targetUser->syncRoles([$request->role]);

        return redirect()->back()->with('success', "Rôle mis à jour : {$request->role}.");
    }
}
