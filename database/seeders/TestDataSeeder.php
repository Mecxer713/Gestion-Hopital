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
use Modules\Patients\Models\Patient;
use Modules\Soins\Models\Consultation;
use Modules\Soins\Models\Fiche;
use Modules\Agenda\Models\RendezVous;
use Modules\Facturation\Models\Facture;
use Modules\Stock\Models\LotProduit;
use Modules\Facturation\Models\Paiement;
use Modules\Stock\Models\Produit;
use Modules\Facturation\Models\Tarif;
use App\Support\Numero;
use Modules\Hospitalisation\Models\Chambre;
use Modules\Soins\Models\Ordonnance;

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
            // Les événements des modèles sont coupés pendant le seed : numéro et naissance sont posés ici.
            $patients = Patient::factory(50)->create([
                'proprietaite_id' => $hopital->id
            ])->each(function (Patient $p) {
                $p->num_dossier = Numero::suivant($p->proprietaite_id, 'patient', 'P', 'patients', 'num_dossier');
                $p->date_naissance = now()->subYears((int) $p->age_pat)->toDateString();
                $p->date_naissance_estimee = true;
                $p->save();
            });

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
                    'patient_id' => $patient->id,
                    'nom_malade' => $patient->nom_pat,
                    'nom_medecin' => $medecin->name,
                    'proprietaite_id' => $hopital->id,
                    'age' => $patient->age_pat,
                ])->each(fn (Ordonnance $o) => $o->lignes()->create([
                    'medicament' => $o->medicaments, 'dose' => '1 comprimé', 'frequence' => '3 fois par jour',
                    'duree' => '5 jours', 'quantite' => 15,
                ]));

                // 5. Facture (1 à 2)
                Facture::factory(random_int(1, 2))->create([
                    'patient_id' => $patient->id,
                    'nom_patient' => $patient->nom_pat,
                    'proprietaite_id' => $hopital->id,
                    'devise' => 'USD',
                ])->each(fn (Facture $f) => $this->detailler($f));

                $bar->advance();
            }
            $bar->finish();
            $this->command->newLine();

            // Générer des produits (Pharmacie)
            $this->command->info("  Génération de 30 Produits pharmaceutiques...");
            Produit::factory(30)->create([
                'proprietaite_id' => $hopital->id
            ])->each(fn (Produit $p) => (int) $p->quantite > 0 && LotProduit::create([
                'proprietaite_id' => $hopital->id, 'produit_id' => $p->id, 'numero_lot' => 'LOT-' . $p->id,
                'date_peremption' => $p->date_expiration, 'quantite' => (int) $p->quantite,
            ]));

            // Générer des chambres (Hospitalisation)
            $this->command->info("  Génération de 10 Chambres...");
            Chambre::factory(10)->create([
                'proprietaite_id' => $hopital->id,
                'prix_journalier' => 15,
            ]);

            // Tarifs d'exemple, à remplacer par ceux de l'hôpital
            foreach ([['Consultation générale', 'Consultation', 10], ['Consultation spécialisée', 'Consultation', 20], ['Hémogramme', 'Laboratoire', 8], ['Goutte épaisse', 'Laboratoire', 3], ['Pansement', 'Acte', 5]] as [$libelle, $categorie, $prix]) {
                Tarif::create(['proprietaite_id' => $hopital->id, 'libelle' => $libelle, 'categorie' => $categorie, 'prix' => $prix, 'devise' => 'USD']);
            }
        }

        $this->command->info('✅ Génération terminée avec succès !');
    }

    /** Une facture de démonstration a sa ligne et, si elle est payée, son paiement. */
    private function detailler(Facture $facture): void
    {
        $facture->lignes()->create([
            'categorie' => 'Consultation', 'libelle' => 'Consultation', 'quantite' => 1,
            'prix_unitaire' => $facture->montant_total, 'total' => $facture->montant_total,
        ]);

        if ($facture->statut === Facture::PAYEE) {
            Paiement::create([
                'proprietaite_id' => $facture->proprietaite_id, 'facture_id' => $facture->id, 'montant' => $facture->montant_total,
                'devise' => 'USD', 'montant_recu' => $facture->montant_total, 'devise_recue' => 'USD', 'mode' => 'Espèces', 'recu_le' => $facture->date_facture,
            ]);
            $facture->update(['montant_paye' => $facture->montant_total]);
        }
    }
}
