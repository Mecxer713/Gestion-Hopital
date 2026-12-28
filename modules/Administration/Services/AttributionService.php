<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Administration\Services;

use App\Droits\Droits;
use App\Models\User;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Role;

/** Qui peut donner quoi. Personne ne se donne, ni ne donne à un autre, plus que ce qu'il a. */
class AttributionService
{
    public function __construct(private Droits $droits) {}

    /** Rôles qu'on peut attribuer dans un hôpital, sans celui de la plateforme. */
    public function roles(?int $hopital): Collection
    {
        return Role::where('name', '!=', 'SuperAdmin')->where(fn ($q) => $q->whereNull('proprietaite_id')->when($hopital, fn ($q) => $q->orWhere('proprietaite_id', $hopital)))
            ->orderByRaw('proprietaite_id is not null')->orderBy('id')->get();
    }

    /** Parmi ces droits, ceux que cette personne peut donner. */
    public function accordables(User $auteur, array $codes): array
    {
        return $auteur->hasAnyRole(['Admin', 'SuperAdmin']) ? array_values($codes) : array_values(array_intersect($codes, $this->droits->pour($auteur)));
    }

    public function peutDonner(User $auteur, Role $role, ?int $hopital): bool
    {
        if ($auteur->hasAnyRole(['Admin', 'SuperAdmin'])) {
            return true;
        }

        return $role->name !== 'Admin' && ! array_diff($this->droits->duRole($role, $hopital), $this->droits->pour($auteur));
    }

    /** On règle le compte d'un collègue de son hôpital, jamais le sien. */
    public function exigerCible(User $auteur, User $cible): void
    {
        abort_if($cible->is($auteur), 403, 'Vous ne pouvez pas modifier vos propres droits.');
        if ($auteur->hasRole('SuperAdmin')) {
            return;
        }
        abort_unless($auteur->proprietaite_id && $cible->proprietaite_id === $auteur->proprietaite_id, 403);
        abort_if($cible->hasRole('SuperAdmin') || ($cible->hasRole('Admin') && ! $auteur->hasRole('Admin')), 403);
    }
}
