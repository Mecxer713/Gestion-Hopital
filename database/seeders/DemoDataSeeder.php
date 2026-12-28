<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Database\Seeders;

use App\Models\Service;
use App\Models\User;
use App\Models\Proprietaite;
use App\Models\License;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Seeder de données de test pour l'environnement local.
 *
 * Crée 2 hôpitaux de démonstration, chacun avec :
 *  - 1 Admin
 *  - 1 Médecin
 *  - 1 Infirmier
 *  - 1 Réceptionniste
 *  - 1 Comptable
 *  - 1 Pharmacien
 *  - 1 Directeur médical, 1 Technicien de laboratoire, 1 Radiologue, 1 Responsable RH
 *  - des services. Personne n'y est affecté : le cloisonnement commence avec la première affectation.
 *
 * Le SuperAdmin n'appartient à aucun hôpital.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // ────────────────────────────────────────
        // Hôpital 1 : Clinique Sainte-Marie (avec licence active)
        // ────────────────────────────────────────
        $hopital1 = Proprietaite::firstOrCreate(
            ['nom_firme' => 'Clinique Sainte-Marie'],
            [
                'dateCreation' => now()->subYears(5),
                'adresse'      => '12, Avenue de la Paix, Kinshasa-Gombe',
                'telephone'    => '+243 810 000 001',
                'logo'         => 'default.png',
            ]
        );

        // Licence active pour Hôpital 1
        if (!License::where('proprietaite_id', $hopital1->id)->where('status', 'active')->exists()) {
            License::create([
                'proprietaite_id' => $hopital1->id,
                'key'             => strtoupper(Str::random(4) . '-' . Str::random(4) . '-' . Str::random(4) . '-' . Str::random(4)),
                'status'          => 'active',
                'max_users'       => 20,
                'max_patients'    => 5000,
                'expires_at'      => now()->addYear(),
            ]);
        }

        // Utilisateurs Hôpital 1
        $this->createHospitalUsers($hopital1, 'sainte-marie');

        // ────────────────────────────────────────
        // Hôpital 2 : Polyclinique Moderne (sans licence = freemium)
        // ────────────────────────────────────────
        $hopital2 = Proprietaite::firstOrCreate(
            ['nom_firme' => 'Polyclinique Moderne'],
            [
                'dateCreation' => now()->subYears(2),
                'adresse'      => '45, Boulevard Lumumba, Kinshasa-Lemba',
                'telephone'    => '+243 810 000 002',
                'logo'         => 'default.png',
            ]
        );

        // Utilisateurs Hôpital 2
        $this->createHospitalUsers($hopital2, 'polymoderne');

        // ────────────────────────────────────────
        // Log de synthèse
        // ────────────────────────────────────────
        $this->command->newLine();
        $this->command->info('🏥 Données de démonstration créées :');
        $this->command->newLine();

        $this->command->table(
            ['Email', 'Mot de passe', 'Rôle', 'Hôpital'],
            [
                // SuperAdmin (pas d'hôpital)
                ['superadmin@example.com', 'password', 'SuperAdmin', '— (Plateforme)'],
                // Hôpital 1
                ['admin@sainte-marie.com', 'password', 'Admin', 'Clinique Sainte-Marie ✅ (licencié)'],
                ['medecin@sainte-marie.com', 'password', 'Médecin', 'Clinique Sainte-Marie'],
                ['infirmier@sainte-marie.com', 'password', 'Infirmier', 'Clinique Sainte-Marie'],
                ['reception@sainte-marie.com', 'password', 'Réceptionniste', 'Clinique Sainte-Marie'],
                ['comptable@sainte-marie.com', 'password', 'Comptable', 'Clinique Sainte-Marie'],
                ['pharmacien@sainte-marie.com', 'password', 'Pharmacien', 'Clinique Sainte-Marie'],
                ['directeur@sainte-marie.com', 'password', 'Directeur médical', 'Clinique Sainte-Marie'],
                ['labo@sainte-marie.com', 'password', 'Technicien de laboratoire', 'Clinique Sainte-Marie'],
                ['radiologue@sainte-marie.com', 'password', 'Radiologue', 'Clinique Sainte-Marie'],
                ['rh@sainte-marie.com', 'password', 'Responsable RH', 'Clinique Sainte-Marie'],
                // Hôpital 2
                ['admin@polymoderne.com', 'password', 'Admin', 'Polyclinique Moderne (freemium)'],
                ['medecin@polymoderne.com', 'password', 'Médecin', 'Polyclinique Moderne'],
                ['reception@polymoderne.com', 'password', 'Réceptionniste', 'Polyclinique Moderne'],
            ]
        );

        $this->command->newLine();
        $this->command->warn('⚠️  Pensez à changer les mots de passe en production !');
    }

    /**
     * Crée les utilisateurs types pour un hôpital donné.
     */
    private function createHospitalUsers(Proprietaite $hopital, string $slug): void
    {
        $users = [
            ['name' => 'Administrateur',        'email' => "admin@{$slug}.com",      'role' => 'Admin'],
            ['name' => 'Dr. Jean Kabila',        'email' => "medecin@{$slug}.com",    'role' => 'Médecin'],
            ['name' => 'Inf. Sophie Tshimanga',  'email' => "infirmier@{$slug}.com",  'role' => 'Infirmier'],
            ['name' => 'Marie Lukusa',           'email' => "reception@{$slug}.com",  'role' => 'Réceptionniste'],
            ['name' => 'Paul Mutombo',           'email' => "comptable@{$slug}.com",  'role' => 'Comptable'],
            ['name' => 'Grâce Ilunga',           'email' => "pharmacien@{$slug}.com", 'role' => 'Pharmacien'],
            ['name' => 'Dr. Aline Mbuyi',        'email' => "directeur@{$slug}.com",  'role' => 'Directeur médical'],
            ['name' => 'Patrick Ngoy',           'email' => "labo@{$slug}.com",       'role' => 'Technicien de laboratoire'],
            ['name' => 'Dr. Chantal Kasongo',    'email' => "radiologue@{$slug}.com", 'role' => 'Radiologue'],
            ['name' => 'Joseph Kalala',          'email' => "rh@{$slug}.com",         'role' => 'Responsable RH'],
        ];

        foreach (['Médecine interne' => 'Clinique', 'Pédiatrie' => 'Clinique', 'Urgences' => 'Urgences', 'Bloc opératoire' => 'Bloc opératoire', 'Laboratoire' => 'Médico-technique'] as $nom => $type) {
            Service::firstOrCreate(['proprietaite_id' => $hopital->id, 'nom' => $nom], ['type' => $type]);
        }

        foreach ($users as $userData) {
            $user = User::firstOrCreate(
                ['email' => $userData['email']],
                [
                    'name'              => $userData['name'],
                    'password'          => Hash::make('password'),
                    'email_verified_at' => now(),
                    'proprietaite_id'   => $hopital->id,
                ]
            );

            if (!$user->hasRole($userData['role'])) {
                $user->assignRole($userData['role']);
            }
        }
    }
}
