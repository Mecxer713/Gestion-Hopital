<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Proprietaite;
use App\Models\User;
use App\Models\Patient;
use App\Models\Consultation;
use App\Models\Fiche;
use App\Models\RendezVous;
use App\Models\Facture;
use App\Models\Produit;
use App\Models\Chambre;
use App\Models\Ordonnance;

class TestDataSeeder extends Seeder
{
    public function run(): void
    {
        $hopitaux = Proprietaite::all();

        if ($hopitaux->isEmpty()) {
            $this->command->warn("Aucun hôpital trouvé. Veuillez exécuter DemoDataSeeder d'abord.");
            return;
        }

        $this->command->info('🧪 Début de la génération de données de test massives (100+)');

        foreach ($hopitaux as $hopital) {
            $this->command->info("➔ Hôpital : {$hopital->nom_firme}");

            // Générer 50 Patients par hôpital (soit 100 au total pour 2 hôpitaux)
            $patients = Patient::factory(50)->create([
                'proprietaite_id' => $hopital->id
            ]);

            // Récupérer les médecins de l'hôpital
            $medecins = User::role('Médecin')->where('proprietaite_id', $hopital->id)->get();
            
            // S'il n'y a pas de médecin, on passe (le DemoDataSeeder en crée un par défaut)
            if ($medecins->isEmpty()) {
                $this->command->warn("  Pas de médecin trouvé pour cet hôpital. Génération des RDVs ignorée.");
                continue;
            }

            // Pour chaque patient, générer des données liées (Consultations, Factures, Fiches, etc.)
            $bar = $this->command->getOutput()->createProgressBar(count($patients));
            
            foreach ($patients as $patient) {
                $medecin = $medecins->random();

                // 1. Fiche Médicale
                Fiche::factory()->create([
                    'numP' => $patient->id,
                    'proprietaite_id' => $hopital->id,
                    'nomComplet' => $patient->nom_pat,
                    'age' => $patient->age_pat,
                    'adresse' => $patient->adresse_pat,
                ]);

                // 2. Rendez-vous (1 à 3 par patient)
                RendezVous::factory(random_int(1, 3))->create([
                    'patient_id' => $patient->id,
                    'medecin_id' => $medecin->id,
                    'proprietaite_id' => $hopital->id,
                ]);

                // 3. Consultation (0 à 2)
                Consultation::factory(random_int(0, 2))->create([
                    'numP' => $patient->id,
                    'proprietaite_id' => $hopital->id,
                    'nomComplet' => $patient->nom_pat,
                    'age' => $patient->age_pat,
                    'adresse' => $patient->adresse_pat,
                ]);

                // 4. Ordonnance (0 à 2)
                Ordonnance::factory(random_int(0, 2))->create([
                    'nom_malade' => $patient->nom_pat,
                    'nom_medecin' => $medecin->name,
                    'proprietaite_id' => $hopital->id,
                    'age' => $patient->age_pat,
                ]);

                // 5. Facture (1 à 2)
                Facture::factory(random_int(1, 2))->create([
                    'nom_patient' => $patient->nom_pat,
                    'proprietaite_id' => $hopital->id,
                ]);

                $bar->advance();
            }
            $bar->finish();
            $this->command->newLine();

            // Générer des produits (Pharmacie)
            $this->command->info("  Génération de 30 Produits pharmaceutiques...");
            Produit::factory(30)->create([
                'proprietaite_id' => $hopital->id
            ]);

            // Générer des chambres (Hospitalisation)
            $this->command->info("  Génération de 10 Chambres...");
            Chambre::factory(10)->create([
                'proprietaite_id' => $hopital->id
            ]);
        }

        $this->command->info('✅ Génération terminée avec succès !');
    }
}
