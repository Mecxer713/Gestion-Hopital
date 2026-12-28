<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            // 1. Rôles & permissions (toujours en premier)
            RolesAndPermissionsSeeder::class,
        ]);

        // Jamais de comptes ni de patients fictifs en production.
        if (app()->environment('production')) {
            return;
        }

        $this->call([
            // 2. Données de démonstration (hôpitaux + utilisateurs types)
            DemoDataSeeder::class,

            // 3. Génération massive de données de test (Patients, Consultations, Factures...)
            TestDataSeeder::class,
        ]);
    }
}
