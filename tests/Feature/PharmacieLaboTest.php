<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Tests\Feature;

use App\Models\Delivrance;
use App\Models\ExamenLabo;
use App\Models\Facture;
use App\Models\LotProduit;
use App\Models\ModeleExamen;
use App\Models\Ordonnance;
use App\Models\Patient;
use App\Models\Produit;
use App\Models\Reception;
use Inertia\Testing\AssertableInertia as Assert;

class PharmacieLaboTest extends HospitalTestCase
{
    private function patient(array $plus = []): Patient
    {
        return Patient::create(['nom_pat' => 'Mbuyi Anne', 'age_pat' => 25, 'adresse_pat' => 'x', 'tel_pat' => '0', 'type_pat' => 'Privé', 'proprietaite_id' => $this->hopitalA->id, ...$plus]);
    }

    private function produit(string $nom = 'Paracétamol 500 mg', array $plus = []): Produit
    {
        return Produit::factory()->create(['designation_prod' => $nom, 'quantite' => '10', 'prix_unitaire' => '2', 'date_expiration' => now()->addMonth()->toDateString(), 'proprietaite_id' => $this->hopitalA->id, ...$plus]);
    }

    private function prescription(Patient $patient, array $lignes, array $plus = []): array
    {
        return [
            'patient_id' => $patient->id, 'nom_medecin' => 'Dr. K', 'datedes' => now()->toDateString(),
            'lignes' => array_map(fn ($l) => ['dose' => '1', 'frequence' => '3 fois par jour', 'duree' => '3 jours', 'quantite' => 9, ...$l], $lignes), ...$plus,
        ];
    }

    public function test_alerte_d_allergie_a_confirmer(): void
    {
        $this->actingAs($this->utilisateur('Médecin', $this->hopitalA));
        $corps = $this->prescription($this->patient(['allergies' => 'Allergique aux pénicillines']), [['medicament' => 'Amoxicilline 500 mg']]);

        $this->post('/ordonnances', $corps)->assertSessionHasErrors('allergie');
        $this->post('/ordonnances', $this->prescription(Patient::first(), [['medicament' => 'Quinine']]))->assertSessionHasNoErrors();
        $this->post('/ordonnances', [...$corps, 'allergie_confirmee' => true])->assertSessionHasNoErrors();

        $ordonnance = Ordonnance::latest('id')->first();
        $this->assertStringContainsString('Amoxicilline', $ordonnance->alerte_allergie);
        $this->assertStringContainsString('3 fois par jour, pendant 3 jours', $ordonnance->medicaments);
        $this->get("/ordonnances/{$ordonnance->id}/edit")->assertOk();
        $this->get("/ordonnances/{$ordonnance->id}/pdf")->assertOk();
    }

    public function test_delivrance_par_lot_puis_annulation(): void
    {
        $produit = $this->produit();
        $proche = LotProduit::withoutEvents(fn () => app(\App\Services\StockService::class)->entrer($produit, 4, 'L2', now()->addWeek()->toDateString(), 'test'));
        $perime = app(\App\Services\StockService::class)->entrer($produit, 50, 'L0', now()->subDay()->toDateString(), 'test');
        $this->assertEquals(64, $produit->fresh()->quantite);

        $this->actingAs($this->utilisateur('Médecin', $this->hopitalA));
        $this->post('/ordonnances', $this->prescription($this->patient(), [['produit_id' => $produit->id]]))->assertSessionHasNoErrors();
        $ordonnance = Ordonnance::first();
        $ligne = $ordonnance->lignes->first();
        $this->assertSame('18.00', $ordonnance->prix_tot);
        $this->get('/pharmacie')->assertForbidden();

        $this->actingAs($this->utilisateur('Pharmacien', $this->hopitalA));
        $this->get('/pharmacie')->assertInertia(fn (Assert $p) => $p->has('ordonnances.data', 1));
        $this->get("/pharmacie/ordonnances/{$ordonnance->id}")->assertInertia(fn (Assert $p) => $p->where('produits.0.disponible', fn ($v) => (int) $v === 14));
        $delivrer = fn (int $q) => $this->post("/pharmacie/ordonnances/{$ordonnance->id}", ['lignes' => [['id' => $ligne->id, 'produit_id' => $produit->id, 'quantite' => $q]]]);
        $delivrer(10)->assertSessionHasErrors('lignes');
        $delivrer(6)->assertSessionHasNoErrors();

        // Le lot qui périme le premier part d'abord ; le lot périmé ne bouge pas.
        $this->assertSame([0, 50], [$proche->fresh()->quantite, $perime->fresh()->quantite]);
        $this->assertEquals([58, 6], [$produit->fresh()->quantite, $ligne->fresh()->quantite_delivree]);
        $facture = Facture::first();
        $this->assertEquals([12, 'En attente', false], [$facture->montant_total, $facture->statut, $facture->estModifiable()]);

        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));
        $this->patch("/factures/{$facture->id}/annuler")->assertSessionHasErrors('facture');
        $this->delete("/ordonnances/{$ordonnance->id}")->assertSessionHasErrors('ordonnance');
        $this->patch('/delivrances/' . Delivrance::first()->id . '/annuler')->assertSessionHasNoErrors();
        $this->assertSame(['Annulée', 4, 0], [$facture->fresh()->statut, $proche->fresh()->quantite, $ligne->fresh()->quantite_delivree]);
        $this->assertEquals(64, $produit->fresh()->quantite);
    }

    public function test_reception_entamee_et_inventaire(): void
    {
        $produit = $this->produit();
        $this->actingAs($this->utilisateur('Pharmacien', $this->hopitalA));
        $reception = ['num_reception' => 1, 'num_produit' => $produit->id_prod, 'nom_produit' => 'X', 'qte_commande' => 5, 'qte_receptionne' => 5, 'unite_mesure' => 'Boîte', 'prix_total' => 1, 'numero_lot' => 'R1', 'date_peremption' => now()->addDays(2)->toDateString()];
        $this->post('/receptions', $reception)->assertSessionHas('success');
        $lot = LotProduit::where('numero_lot', 'R1')->first();
        $this->assertSame(now()->addDays(2)->toDateString(), $produit->fresh()->date_expiration);

        $this->get("/produits/{$produit->id}/stock")->assertOk();
        $this->post("/produits/{$produit->id}/inventaire", ['motif' => 'Casse', 'comptes' => [$lot->id => 1], 'nouveau' => ['quantite' => 3, 'numero_lot' => 'N']])->assertSessionHasNoErrors();
        $this->assertEquals(14, $produit->fresh()->quantite);

        // Il ne reste qu'une boîte de ce lot : la réception ne peut plus être annulée en entier.
        $this->delete('/receptions/' . Reception::first()->id)->assertSessionHasErrors('stock');
        $this->put('/receptions/' . Reception::first()->id, [...$reception, 'qte_receptionne' => 6])->assertSessionHasNoErrors();
        $this->assertSame(2, $lot->fresh()->quantite);
    }

    public function test_modele_d_examen_et_compte_rendu(): void
    {
        $patient = $this->patient();
        $this->actingAs($this->utilisateur('Médecin', $this->hopitalA));
        $this->post('/modeles-examen', ['nom' => 'Glycémie', 'type_examen' => 'Biochimie', 'parametres' => [['parametre' => 'Glucose', 'unite' => 'g/L', 'valeur_min' => 0.7, 'valeur_max' => 1.1]]])->assertSessionHasNoErrors();
        $modele = ModeleExamen::first();
        $examen = ['patient_id' => $patient->id, 'modele_examen_id' => $modele->id, 'type_examen' => 'Biochimie', 'statut' => 'En attente'];
        $this->post('/labo', $examen)->assertSessionHasNoErrors();
        $id = ExamenLabo::value('id');

        $this->get("/labo/{$id}/edit")->assertInertia(fn (Assert $p) => $p->where('parametres.0.parametre', 'Glucose'));
        $this->get("/labo/{$id}/pdf")->assertSessionHas('error');
        $this->put("/labo/{$id}", [...$examen, 'statut' => 'Terminé', 'resultats' => [['parametre' => 'Glucose', 'valeur' => '']]])->assertSessionHasErrors('resultats');
        $this->put("/labo/{$id}", [...$examen, 'statut' => 'Terminé', 'resultats' => [
            ['parametre' => 'Glucose', 'valeur' => '1,4', 'valeur_min' => 0.7, 'valeur_max' => 1.1],
            ['parametre' => 'Aspect', 'valeur' => 'Clair'],
        ]])->assertSessionHasNoErrors();
        $this->assertSame([true, false], ExamenLabo::first()->resultats->pluck('anormal')->all());
        $this->get("/labo/{$id}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_le_pharmacien_ne_voit_ni_les_dossiers_ni_la_caisse(): void
    {
        $this->actingAs($this->utilisateur('Pharmacien', $this->hopitalA));
        foreach (['/patients', '/factures', '/caisse', '/consultations', '/agents'] as $url) {
            $this->get($url)->assertForbidden();
        }
        foreach (['/dashboard', '/produits', '/commandes', '/receptions', '/fournisseurs'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
