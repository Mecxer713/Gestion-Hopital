<?php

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

            // 2. Données de démonstration (hôpitaux + utilisateurs types)
            DemoDataSeeder::class,

            // 3. Génération massive de données de test (Patients, Consultations, Factures...)
            TestDataSeeder::class,
        ]);
    }
}
