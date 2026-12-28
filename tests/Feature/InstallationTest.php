<?php

/**
 * FAVORIX HEALTH
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Tests\Feature;

use App\Droits\Droits;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InstallationTest extends TestCase
{
    use RefreshDatabase;

    public function test_une_base_neuve_recoit_tous_les_roles_et_les_donnees_de_demonstration(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertEqualsCanonicalizing(array_keys(Droits::ROLES), Role::whereNull('proprietaite_id')->pluck('name')->all());
        $this->assertTrue(User::where('email', 'directeur@sainte-marie.com')->sole()->hasRole('Directeur médical'));
    }
}
