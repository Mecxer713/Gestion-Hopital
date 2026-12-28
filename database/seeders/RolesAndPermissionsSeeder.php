<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Database\Seeders;

use App\Droits\Droits;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;
use App\Models\Proprietaite;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // ============================================
        // 1. CRÉATION DES PERMISSIONS (AVEC VÉRIFICATION)
        // ============================================
        
        // Patients
        $patientPermissions = [
            'view_patients',
            'create_patients',
            'edit_patients',
            'delete_patients',
            'export_patients',
        ];
        
        // Consultations
        $consultationPermissions = [
            'view_consultations',
            'create_consultations',
            'edit_consultations',
            'delete_consultations',
            'validate_consultations',
        ];
        
        // Rendez-vous
        $appointmentPermissions = [
            'view_appointments',
            'create_appointments',
            'edit_appointments',
            'delete_appointments',
            'confirm_appointments',
            'cancel_appointments',
        ];
        
        // Factures / Paiements
        $billingPermissions = [
            'view_bills',
            'create_bills',
            'edit_bills',
            'delete_bills',
            'validate_bills',
            'export_bills',
        ];
        
        // Médicaments / Ordonnances
        $prescriptionPermissions = [
            'view_prescriptions',
            'create_prescriptions',
            'edit_prescriptions',
            'delete_prescriptions',
            'print_prescriptions',
        ];
        
        // Utilisateurs (gestion des comptes)
        $userPermissions = [
            'view_users',
            'create_users',
            'edit_users',
            'delete_users',
            'manage_roles',
        ];
        
        // Rapports / Statistiques
        $reportPermissions = [
            'view_reports',
            'export_reports',
            'generate_statistics',
        ];
        
        // Paramètres / Configuration
        $settingsPermissions = [
            'manage_settings',
            'manage_specialties',
            'manage_services',
            'manage_insurance',
        ];

        // Toutes les permissions
        $allPermissions = array_merge(
            $patientPermissions,
            $consultationPermissions,
            $appointmentPermissions,
            $billingPermissions,
            $prescriptionPermissions,
            $userPermissions,
            $reportPermissions,
            $settingsPermissions
        );
        
        // Création des permissions avec vérification
        foreach ($allPermissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web'
            ]);
        }

        // ============================================
        // 2. CRÉATION DES RÔLES (AVEC VÉRIFICATION)
        // ============================================

        // Tous les rôles livrés avec le logiciel ; leurs droits de départ viennent des modules.
        foreach (array_keys(Droits::ROLES) as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        // --- Rôle: Réceptionniste ---
        $receptionniste = Role::firstOrCreate(['name' => 'Réceptionniste', 'guard_name' => 'web']);
        $receptionniste->syncPermissions([
            // Patients
            'view_patients',
            'create_patients',
            'edit_patients',
            // Consultations (lecture seulement)
            'view_consultations',
            // Rendez-vous (gestion complète)
            'view_appointments',
            'create_appointments',
            'edit_appointments',
            'delete_appointments',
            'confirm_appointments',
            'cancel_appointments',
            // Factures (lecture et création)
            'view_bills',
            'create_bills',
            // Rapports (lecture)
            'view_reports',
        ]);

        // --- Rôle: Médecin ---
        $medecin = Role::firstOrCreate(['name' => 'Médecin', 'guard_name' => 'web']);
        $medecin->syncPermissions([
            // Patients (lecture et édition)
            'view_patients',
            'edit_patients',
            // Consultations (gestion complète)
            'view_consultations',
            'create_consultations',
            'edit_consultations',
            'delete_consultations',
            'validate_consultations',
            // Rendez-vous (gestion complète)
            'view_appointments',
            'create_appointments',
            'edit_appointments',
            'confirm_appointments',
            'cancel_appointments',
            // Ordonnances (gestion complète)
            'view_prescriptions',
            'create_prescriptions',
            'edit_prescriptions',
            'delete_prescriptions',
            'print_prescriptions',
            // Rapports (lecture)
            'view_reports',
            'export_reports',
        ]);

        // --- Rôle: Infirmier(ère) ---
        $infirmier = Role::firstOrCreate(['name' => 'Infirmier', 'guard_name' => 'web']);
        $infirmier->syncPermissions([
            'view_patients',
            'edit_patients',
            'view_consultations',
            'create_consultations',
            'edit_consultations',
            'view_appointments',
            'view_prescriptions',
        ]);

        // --- Rôle: Comptable ---
        $comptable = Role::firstOrCreate(['name' => 'Comptable', 'guard_name' => 'web']);
        $comptable->syncPermissions([
            'view_patients',
            'view_bills',
            'create_bills',
            'edit_bills',
            'validate_bills',
            'export_bills',
            'view_reports',
            'export_reports',
            'generate_statistics',
        ]);

        // --- Rôle: Pharmacien --- (l'accès aux modules passe par le rôle)
        Role::firstOrCreate(['name' => 'Pharmacien', 'guard_name' => 'web'])->syncPermissions(['view_prescriptions']);

        // --- Rôle: Super Admin (Platform) ---
        $superAdmin = Role::firstOrCreate(['name' => 'SuperAdmin', 'guard_name' => 'web']);
        // SuperAdmin a toutes les permissions
        $superAdmin->syncPermissions($allPermissions);

        // --- Rôle: Admin (Hôpital) ---
        $admin = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        // L'admin d'hôpital a toutes les permissions
        $admin->syncPermissions($allPermissions);

        // ============================================
        // 3. CRÉATION D'UN PROPRIETAITE PAR DÉFAUT
        // ============================================
        $defaultProprietaite = Proprietaite::firstOrCreate(
            ['nom_firme' => 'Hôpital Général'],
            [
                'dateCreation' => now(),
                'adresse' => '123 Avenue de la Santé',
                'telephone' => '0000000000',
                'logo' => 'default.png',
                'license_key' => \Illuminate\Support\Str::uuid(),
                'license_status' => 'active',
                'license_expires_at' => now()->addYear(),
            ]
        );

        // ============================================
        // 4. CRÉATION D'UN SUPER ADMIN ET D'UN ADMIN PAR DÉFAUT
        // ============================================
        
        // « password » uniquement en local ; ailleurs, valeur fournie ou aléatoire.
        $enLocal = app()->environment('local', 'development', 'testing');
        $motDePasseAdmin = $enLocal
            ? 'password'
            : (config('hospital.seed_admin_password') ?: \Illuminate\Support\Str::password(16, symbols: false));

        // Vérifier si le superadmin existe déjà
        $superAdminUser = User::where('email', 'superadmin@example.com')->first();
        
        $nouveauxComptes = [];

        if (!$superAdminUser) {
            $nouveauxComptes[] = 'superadmin@example.com';
            $superAdminUser = User::create([
                'name' => 'Super Administrateur',
                'email' => 'superadmin@example.com',
                'password' => Hash::make($motDePasseAdmin),
                'email_verified_at' => now(),
                'proprietaite_id' => null, // SuperAdmin n'appartient à aucun hôpital
            ]);
        }
        
        if (!$superAdminUser->hasRole('SuperAdmin')) {
            $superAdminUser->assignRole('SuperAdmin');
        }

        // ============================================
        // 3. CRÉATION D'UN ADMIN PAR DÉFAUT
        // ============================================
        
        // Vérifier si l'utilisateur admin existe déjà
        $adminUser = User::where('email', 'admin@example.com')->first();
        
        if (!$adminUser) {
            $nouveauxComptes[] = 'admin@example.com';
            $adminUser = User::create([
                'name' => 'Administrateur',
                'email' => 'admin@example.com',
                'password' => Hash::make($motDePasseAdmin),
                'email_verified_at' => now(),
                'proprietaite_id' => $defaultProprietaite->id,
            ]);
        }
        
        // Assigner le rôle admin (sans doublon)
        if (!$adminUser->hasRole('Admin')) {
            $adminUser->assignRole('Admin');
        }

        // ============================================
        // 4. CRÉATION D'UTILISATEURS DE TEST (SI ENVIRONNEMENT DE DEV)
        // ============================================
        
        if (app()->environment('local', 'development')) {
            // Médecin de test
            $medecinUser = User::where('email', 'medecin@example.com')->first();
            if (!$medecinUser) {
                $medecinUser = User::create([
                    'name' => 'Dr. Jean Dupont',
                    'email' => 'medecin@example.com',
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                    'proprietaite_id' => $defaultProprietaite->id,
                ]);
            }
            if (!$medecinUser->hasRole('Médecin')) {
                $medecinUser->assignRole('Médecin');
            }

            // Réceptionniste de test
            $receptionnisteUser = User::where('email', 'receptionniste@example.com')->first();
            if (!$receptionnisteUser) {
                $receptionnisteUser = User::create([
                    'name' => 'Marie Martin',
                    'email' => 'receptionniste@example.com',
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                    'proprietaite_id' => $defaultProprietaite->id,
                ]);
            }
            if (!$receptionnisteUser->hasRole('Réceptionniste')) {
                $receptionnisteUser->assignRole('Réceptionniste');
            }

            // Infirmier de test
            $infirmierUser = User::where('email', 'infirmier@example.com')->first();
            if (!$infirmierUser) {
                $infirmierUser = User::create([
                    'name' => 'Sophie Bernard',
                    'email' => 'infirmier@example.com',
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                    'proprietaite_id' => $defaultProprietaite->id,
                ]);
            }
            if (!$infirmierUser->hasRole('Infirmier')) {
                $infirmierUser->assignRole('Infirmier');
            }
        }

        // ============================================
        // 5. LOG DES INFORMATIONS DE CONNEXION
        // ============================================
        
        $this->command->info('✅ Seed des rôles et permissions terminé avec succès !');
        $this->command->newLine();
        
        if (app()->environment('local', 'development')) {
            $this->command->info('📋 Utilisateurs créés :');
            $this->command->table(
                ['Email', 'Mot de passe', 'Rôle'],
                [
                    ['superadmin@example.com', 'password', 'SuperAdmin'],
                    ['admin@example.com', 'password', 'Admin'],
                    ['medecin@example.com', 'password', 'Médecin'],
                    ['receptionniste@example.com', 'password', 'Réceptionniste'],
                    ['infirmier@example.com', 'password', 'Infirmier'],
                ]
            );
            $this->command->newLine();
            $this->command->warn('⚠️  Pensez à changer les mots de passe par défaut en production !');
        }

        if (! $enLocal && $nouveauxComptes) {
            $this->command->warn('Comptes créés : ' . implode(', ', $nouveauxComptes));
            $this->command->warn("Mot de passe (affiché une seule fois) : {$motDePasseAdmin}");
        }
    }
}