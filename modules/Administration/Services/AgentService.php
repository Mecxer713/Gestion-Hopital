<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Administration\Services;

use App\Models\User;
use App\Services\LicenseService;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;
use Modules\Administration\Models\Agent;
use Spatie\Permission\Models\Role;

/** Création d'un agent et de son compte, depuis le formulaire ou un fichier Excel. */
class AgentService
{
    public function __construct(private LicenseService $licences, private AttributionService $attribution) {}

    /** Sans e-mail, seule la fiche est créée. */
    public function creer(array $data, User $par, string $motDePasse): Agent
    {
        return DB::transaction(function () use ($data, $par, $motDePasse) {
            $agent = Agent::create(array_diff_key($data, ['email' => 1]));
            if (blank($data['email'] ?? null)) {
                return $agent;
            }
            $this->licences->exigerPlaceUtilisateur(Tenant::current());
            $user = User::create(['name' => $agent->noms, 'email' => $data['email'], 'password' => $motDePasse, 'proprietaite_id' => $agent->proprietaite_id]);

            // Le rôle se donne avec le droit de donner des rôles : créer une fiche ne suffit pas.
            $role = Role::where('name', $agent->categorie)->whereNull('proprietaite_id')->whereNotIn('name', ['SuperAdmin', 'Admin'])->first();
            if ($role && $par->can('UTILISATEURS:UPDATE') && $this->attribution->peutDonner($par, $role, $agent->proprietaite_id)) {
                $user->assignRole($role);
            }
            $agent->update(['user_id' => $user->id]);

            return $agent->setRelation('user', $user);
        });
    }
}
