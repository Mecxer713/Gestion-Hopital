<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Admissions\Tests;

use Inertia\Testing\AssertableInertia as Assert;
use Modules\Admissions\Models\Visite;
use Modules\Facturation\Models\ActeFacturable;
use Modules\Facturation\Models\Facture;
use Modules\Facturation\Models\Tarif;
use Modules\Laboratoire\Models\ExamenLabo;
use Modules\Patients\Models\Patient;
use Modules\Urgences\Models\Passage;
use Tests\Feature\HospitalTestCase;

class AdmissionsTest extends HospitalTestCase
{
    public function test_de_l_accueil_a_la_facture_sans_ressaisie(): void
    {
        $patient = Patient::factory()->create(['proprietaite_id' => $this->hopitalA->id]);
        Tarif::create(['proprietaite_id' => $this->hopitalA->id, 'libelle' => 'Tout examen', 'categorie' => 'Laboratoire', 'prix' => 5, 'devise' => 'USD', 'declencheur' => 'labo']);
        Tarif::create(['proprietaite_id' => $this->hopitalA->id, 'libelle' => 'Biochimie', 'categorie' => 'Laboratoire', 'prix' => 12, 'devise' => 'USD', 'declencheur' => 'labo:Biochimie']);

        // 1. L'accueil admet : visite, compte et place dans la file, d'un seul geste.
        $accueil = $this->utilisateur('Réceptionniste', $this->hopitalA);
        $this->actingAs($accueil)->post('/admissions', ['patient_id' => $patient->id, 'type' => 'Consultation', 'motif' => 'Fatigue'])->assertSessionHasNoErrors();
        $visite = Visite::sole();
        $this->assertSame('Consultation', Passage::sole()->file);
        $this->post('/admissions', ['patient_id' => $patient->id, 'type' => 'Urgence', 'motif' => 'x'])->assertSessionHasErrors('patient_id');

        // 2. Le médecin demande un examen, le laboratoire valide : l'acte arrive sur le compte, au tarif le plus précis.
        $this->actingAs($this->utilisateur('Médecin', $this->hopitalA))->post('/labo', ['patient_id' => $patient->id, 'type_examen' => 'Biochimie', 'statut' => 'En attente'])->assertSessionHasNoErrors();
        $examen = ExamenLabo::sole();
        $this->actingAs($this->utilisateur('Technicien de laboratoire', $this->hopitalA));
        $this->put("/labo/{$examen->id}", ['patient_id' => $patient->id, 'type_examen' => 'Biochimie', 'statut' => 'En cours', 'resultats' => [['parametre' => 'Glucose', 'valeur' => '1']]])->assertSessionHasNoErrors();
        $this->assertSame(0, ActeFacturable::count());
        $this->post("/labo/{$examen->id}/valider")->assertSessionHasNoErrors();
        $acte = ActeFacturable::sole();
        $this->assertSame([12.0, 'À facturer', $patient->id], [$acte->prix, $acte->statut, $acte->patient_id]);
        $this->assertSame($visite->id, $acte->compte->source_id);

        // 3. La caisse facture, accorde une remise ; annuler la facture rend l'acte.
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));
        $this->get('/comptes')->assertInertia(fn (Assert $p) => $p->where('comptes.data.0.totaux.0.total', 12));
        $this->post("/patients/{$patient->id}/compte/facturer", ['actes' => [$acte->id]])->assertSessionHasNoErrors();
        $facture = Facture::sole();
        $this->put("/factures/{$facture->id}/remise", ['taux' => 25])->assertSessionHasErrors('motif');
        $this->put("/factures/{$facture->id}/remise", ['taux' => 25, 'motif' => 'Cas social'])->assertSessionHasNoErrors();
        $this->assertSame(9.0, $facture->fresh()->solde);
        $this->get("/factures/{$facture->id}")->assertInertia(fn (Assert $p) => $p->where('remise', 3));
        $this->put("/factures/{$facture->id}/remise", ['taux' => 0])->assertSessionHasNoErrors();
        $this->assertSame(12.0, $facture->fresh()->solde);
        $this->patch("/factures/{$facture->id}/annuler")->assertSessionHasNoErrors();
        $this->assertSame('À facturer', $acte->fresh()->statut);

        $this->actingAs($accueil)->post("/admissions/{$visite->id}/sortie", ['issue' => 'Retour à domicile'])->assertSessionHas('warning');
        $this->assertNotNull($acte->compte->fresh()->ferme_le);
        $this->actingAs($this->utilisateur('Réceptionniste', $this->hopitalB))->get("/admissions/{$visite->id}")->assertNotFound();
    }

    public function test_un_acte_sans_tarif_attend_un_prix(): void
    {
        $patient = Patient::factory()->create(['proprietaite_id' => $this->hopitalA->id]);
        $acte = ActeFacturable::create(['proprietaite_id' => $this->hopitalA->id, 'patient_id' => $patient->id, 'categorie' => 'Soins', 'libelle' => 'Pansement', 'statut' => 'À facturer', 'realise_le' => now()]);
        $this->actingAs($this->utilisateur('Comptable', $this->hopitalA));
        $this->post("/patients/{$patient->id}/compte/facturer", ['actes' => [$acte->id]])->assertSessionHasErrors('actes');
        $this->put("/comptes/actes/{$acte->id}", ['prix' => 4, 'devise' => 'USD', 'quantite' => 2])->assertSessionHasNoErrors();
        $this->post("/patients/{$patient->id}/compte/facturer", ['actes' => [$acte->id]])->assertSessionHasNoErrors();
        $this->assertEquals(8, Facture::sole()->montant_total);
    }
}
