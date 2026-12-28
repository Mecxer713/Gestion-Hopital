<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Tests\Feature;

use App\Models\Proprietaite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Deux hôpitaux distincts et tous les rôles, pour vérifier le cloisonnement. */
abstract class HospitalTestCase extends TestCase
{
    use RefreshDatabase;

    protected Proprietaite $hopitalA;

    protected Proprietaite $hopitalB;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['SuperAdmin', 'Admin', 'Médecin', 'Infirmier', 'Réceptionniste', 'Comptable', 'Pharmacien'] as $role) {
            Role::findOrCreate($role, 'web');
        }

        $this->hopitalA = Proprietaite::factory()->create(['nom_firme' => 'Hôpital A']);
        $this->hopitalB = Proprietaite::factory()->create(['nom_firme' => 'Hôpital B']);
    }

    protected function utilisateur(string $role, ?Proprietaite $hopital = null): User
    {
        $user = User::factory()->create(['proprietaite_id' => $hopital?->id]);
        $user->assignRole($role);

        return $user;
    }
}
