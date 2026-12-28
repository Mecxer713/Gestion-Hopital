<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Tests\Feature;

use Modules\Facturation\Models\ActeFacturable;
use Modules\Facturation\Models\Facture;
use Modules\Facturation\Models\Tarif;
use Modules\Hospitalisation\Models\Chambre;
use Modules\Hospitalisation\Models\Hebergement;
use Modules\Laboratoire\Models\ExamenLabo;
use Modules\Patients\Models\Entreprise;
use Modules\Patients\Models\Patient;
use Modules\Soins\Models\Fiche;
use Modules\SoinsInfirmiers\Models\SoinPlanifie;

/** Les modules reliés entre eux, du lit à la facture partagée avec l'assurance. */
class ParcoursTest extends HospitalTestCase
{
    public function test_un_sejour_donne_une_seule_facture_partagee_avec_l_assurance(): void
    {
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));
        $assurance = Entreprise::create(['nom_entrep' => 'Assurance', 'type' => 'Assurance', 'taux_prise_en_charge' => 80, 'telephone' => '', 'adresse' => '', 'proprietaite_id' => $this->hopitalA->id]);
        $patient = Patient::factory()->create(['proprietaite_id' => $this->hopitalA->id, 'type_pat' => 'Abonné', 'entreprise_id' => $assurance->id]);
        foreach (['labo' => 12, 'soin' => 3] as $declencheur => $prix) {
            Tarif::create(['proprietaite_id' => $this->hopitalA->id, 'libelle' => $declencheur, 'categorie' => 'Acte', 'prix' => $prix, 'devise' => 'USD', 'declencheur' => $declencheur]);
        }
        Fiche::create(['proprietaite_id' => $this->hopitalA->id, 'numF' => 'F1', 'numP' => $patient->id, 'nomComplet' => $patient->nom_pat, 'age' => 40, 'adresse' => 'x', 'dateCreation' => now()->toDateString(), 'poids' => 70, 'temperature' => 37, 'taille' => 1.7]);
        $chambre = Chambre::create(['numero' => 1, 'localisation' => 'A', 'capacite' => 1, 'etat' => false, 'prix_journalier' => 10, 'proprietaite_id' => $this->hopitalA->id]);
        $this->post('/hebergements', ['numF' => 'F1', 'dateCreation' => now()->toDateString(), 'chambre_id' => $chambre->id, 'motif' => 'Palu'])->assertSessionHasNoErrors();

        // Pendant le séjour : un examen validé et un soin fait.
        $this->post('/labo', ['patient_id' => $patient->id, 'type_examen' => 'Biochimie', 'statut' => 'En attente'])->assertSessionHasNoErrors();
        $this->actingAs($this->utilisateur('Technicien de laboratoire', $this->hopitalA));
        $this->put('/labo/' . ExamenLabo::sole()->id, ['patient_id' => $patient->id, 'type_examen' => 'Biochimie', 'statut' => 'En cours', 'resultats' => [['parametre' => 'Glucose', 'valeur' => '1']]])->assertSessionHasNoErrors();
        $this->post('/labo/' . ExamenLabo::sole()->id . '/valider')->assertSessionHasNoErrors();
        $this->actingAs($this->utilisateur('Infirmier', $this->hopitalA));
        $this->post("/patients/{$patient->id}/soins", ['type' => SoinPlanifie::TYPES[0], 'libelle' => 'Pansement', 'debut' => now()->format('Y-m-d H:i'), 'nombre' => 1])->assertSessionHasNoErrors();
        $this->patch('/soins/' . SoinPlanifie::sole()->id, ['fait' => true])->assertSessionHasNoErrors();
        $this->assertSame(2, ActeFacturable::count());
        $this->assertSame(0, Facture::count());

        // À la sortie : 2 nuits + 12 + 3 = 35, dont 80 % à l'assurance.
        $this->travel(2)->days();
        $this->patch('/hebergements/' . Hebergement::sole()->id . '/sortie')->assertSessionHas('success');
        $facture = Facture::sole();
        $this->assertSame([35.0, 28.0, 7.0], [(float) $facture->montant_total, (float) $facture->part_entreprise, $facture->solde]);
        $this->assertSame(['Facturé'], ActeFacturable::pluck('statut')->unique()->all());
    }
}
