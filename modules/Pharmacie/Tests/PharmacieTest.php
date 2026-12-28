<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Pharmacie\Tests;

use Inertia\Testing\AssertableInertia as Assert;
use Modules\Facturation\Models\Facture;
use Modules\Patients\Models\Patient;
use Modules\Pharmacie\Models\Delivrance;
use Modules\Soins\Models\Ordonnance;
use Modules\Stock\Models\LotProduit;
use Modules\Stock\Models\Produit;
use Tests\Feature\HospitalTestCase;

class PharmacieTest extends HospitalTestCase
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

    public function test_delivrance_par_lot_puis_annulation(): void
    {
        $produit = $this->produit();
        $proche = LotProduit::withoutEvents(fn () => app(\Modules\Stock\Services\StockService::class)->entrer($produit, 4, 'L2', now()->addWeek()->toDateString(), 'test'));
        $perime = app(\Modules\Stock\Services\StockService::class)->entrer($produit, 50, 'L0', now()->subDay()->toDateString(), 'test');
        $this->assertEquals(64, $produit->fresh()->quantite);

        $this->actingAs($this->utilisateur('Médecin', $this->hopitalA));
        $this->post('/ordonnances', $this->prescription($this->patient(), [['produit_id' => $produit->id]], ['valider' => true]))->assertSessionHasNoErrors();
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
