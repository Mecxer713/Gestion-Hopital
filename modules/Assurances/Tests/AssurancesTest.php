<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Assurances\Tests;

use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Assurances\Models\ConnexionPayeur;
use Modules\Assurances\Models\PriseEnCharge;
use Modules\Assurances\Models\Rejet;
use Modules\Assurances\Models\Transmission;
use Modules\Assurances\Services\TransmissionService;
use Modules\Facturation\Models\Couverture;
use Modules\Facturation\Models\Facture;
use Modules\Facturation\Models\ReleveEntreprise;
use Modules\Patients\Models\Entreprise;
use Modules\Patients\Models\Patient;
use Tests\Feature\HospitalTestCase;

class AssurancesTest extends HospitalTestCase
{
    public function test_droits_transmission_rejet_et_refacturation(): void
    {
        $patient = Patient::factory()->create(['proprietaite_id' => $this->hopitalA->id]);
        $payeur = Entreprise::create(['proprietaite_id' => $this->hopitalA->id, 'nom_entrep' => 'Mutuelle', 'type' => Entreprise::TYPES[0], 'taux_prise_en_charge' => 80, 'telephone' => '', 'adresse' => '', 'actif' => true]);
        $couverture = Couverture::create(['proprietaite_id' => $this->hopitalA->id, 'patient_id' => $patient->id, 'entreprise_id' => $payeur->id, 'ordre' => 1]);
        $compta = $this->utilisateur('Comptable', $this->hopitalA);
        $facturer = fn () => $this->post('/factures', ['patient_id' => $patient->id, 'date_facture' => today()->toDateString(), 'devise' => 'USD', 'lignes' => [['categorie' => 'Acte', 'libelle' => 'Soin', 'quantite' => 1, 'prix_unitaire' => 100]]])->assertSessionHasNoErrors();

        // Droits fermés : le patient paie tout. Droits rouverts : 80 % pour la mutuelle.
        $this->actingAs($this->utilisateur('Réceptionniste', $this->hopitalA))->post("/couvertures/{$couverture->id}/verification", ['statut' => 'Droits fermés'])->assertForbidden();
        $this->actingAs($compta)->post("/couvertures/{$couverture->id}/verification", ['statut' => 'Droits fermés'])->assertSessionHasNoErrors();
        $facturer();
        $this->assertEquals(100, Facture::sole()->solde);
        $this->post("/couvertures/{$couverture->id}/verification", ['statut' => 'Droits ouverts'])->assertSessionHasNoErrors();
        $facturer();
        $facture = Facture::latest('id')->first();
        $this->assertEquals(20, $facture->solde);
        $this->get("/patients/{$patient->id}/assurances")->assertInertia(fn (Assert $p) => $p->where('couvertures.0.verification.statut', 'Droits ouverts')->where('appliques.0.taux', 80));

        // Accord préalable.
        $this->post("/patients/{$patient->id}/prises-en-charge", ['entreprise_id' => $payeur->id, 'objet' => 'Césarienne', 'devise' => 'USD'])->assertSessionHasNoErrors();
        $accord = PriseEnCharge::sole();
        $this->patch("/prises-en-charge/{$accord->id}", ['statut' => 'Accordé'])->assertSessionHasErrors('reference');
        $this->patch("/prises-en-charge/{$accord->id}", ['statut' => 'Accordé', 'reference' => 'A-1'])->assertSessionHasNoErrors();
        $this->delete("/prises-en-charge/{$accord->id}")->assertSessionHasErrors('accord');

        // Relevé, fichier, envoi direct.
        $this->post("/entreprises/{$payeur->id}/releves", ['mois' => now()->format('Y-m')])->assertSessionHasNoErrors();
        $releve = ReleveEntreprise::sole();
        $this->assertStringContainsString($facture->num_facture, $this->get("/assurances/releves/{$releve->id}/fichier/csv")->assertOk()->getContent());
        $this->put("/assurances/payeurs/{$payeur->id}/connexion", ['url' => 'https://127.0.0.1/x', 'actif' => true])->assertForbidden();
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA))->put("/assurances/payeurs/{$payeur->id}/connexion", ['url' => 'https://127.0.0.1/x', 'actif' => true])->assertSessionHasErrors('url');
        ConnexionPayeur::create(['proprietaite_id' => $this->hopitalA->id, 'entreprise_id' => $payeur->id, 'url' => 'https://8.8.8.8/releves', 'jeton' => 'secret', 'actif' => true]);
        Http::fake(['*' => Http::sequence()->push('', 500)->push(['reference' => 'R-9'])]);
        $this->actingAs($compta)->post("/assurances/releves/{$releve->id}/transmettre", ['canal' => 'Connexion'])->assertSessionHas('error');
        $this->post("/assurances/releves/{$releve->id}/transmettre", ['canal' => 'Connexion'])->assertSessionHas('success');
        $this->assertSame('R-9', Transmission::latest('id')->first()->reference);
        Http::assertSent(fn ($r) => $r->hasHeader('Authorization', 'Bearer secret') && (float) $r['montant'] === 80.0);
        $this->delete("/releves/{$releve->id}")->assertSessionHasErrors();

        // Le payeur refuse : la part revient au patient et quitte le relevé.
        $ligne = $facture->payeurs()->sole();
        $this->post("/assurances/releves/{$releve->id}/rejets", ['ligne_id' => $ligne->id, 'motif' => 'Hors délai'])->assertSessionHasNoErrors();
        $rejet = Rejet::sole();
        $this->get('/assurances')->assertInertia(fn (Assert $p) => $p->has('rejets', 1)->has('releves', 1));
        $this->patch("/assurances/rejets/{$rejet->id}", ['statut' => 'Refacturé au patient'])->assertSessionHasNoErrors();
        $this->assertEquals(100, $facture->fresh()->solde);
        $this->assertEquals(0, $releve->fresh()->montant);
        $this->patch("/assurances/rejets/{$rejet->id}", ['statut' => 'Contesté'])->assertSessionHasErrors('rejet');
        $this->get("/assurances/releves/{$releve->id}")->assertOk();
        $this->actingAs($this->utilisateur('Comptable', $this->hopitalB))->get("/assurances/releves/{$releve->id}")->assertNotFound();
    }

    public function test_un_fichier_csv_ne_lance_pas_de_formule(): void
    {
        $payeur = Entreprise::create(['proprietaite_id' => $this->hopitalA->id, 'nom_entrep' => 'X', 'type' => Entreprise::TYPES[0], 'taux_prise_en_charge' => 80, 'telephone' => '', 'adresse' => '', 'actif' => true]);
        $facture = Facture::create(['proprietaite_id' => $this->hopitalA->id, 'num_facture' => 'F1', 'date_facture' => today(), 'nom_patient' => '=1+1', 'montant_total' => 10, 'devise' => 'USD', 'motif' => 'x', 'statut' => 'En attente']);
        $releve = ReleveEntreprise::create(['proprietaite_id' => $this->hopitalA->id, 'entreprise_id' => $payeur->id, 'num_releve' => 'R1', 'periode' => today(), 'devise' => 'USD', 'montant' => 10, 'statut' => 'Émis']);
        $facture->payeurs()->create(['entreprise_id' => $payeur->id, 'montant' => 10, 'releve_entreprise_id' => $releve->id]);
        $this->assertStringContainsString("'=1+1", app(TransmissionService::class)->csv($releve));
    }
}
