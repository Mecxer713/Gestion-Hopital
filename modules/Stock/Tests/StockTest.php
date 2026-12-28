<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Stock\Tests;

use Inertia\Testing\AssertableInertia as Assert;
use Modules\Stock\Models\LotProduit;
use Modules\Stock\Models\Produit;
use Modules\Stock\Models\Reception;
use Tests\Feature\HospitalTestCase;

class StockTest extends HospitalTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA));
    }

    private function produit(string $nom = 'Paracétamol 500 mg', array $plus = []): Produit
    {
        return Produit::factory()->create(['designation_prod' => $nom, 'quantite' => '10', 'prix_unitaire' => '2', 'date_expiration' => now()->addMonth()->toDateString(), 'proprietaite_id' => $this->hopitalA->id, ...$plus]);
    }

    public function test_la_reception_corrige_le_stock_meme_si_le_produit_change(): void
    {
        $p1 = Produit::factory()->create(['quantite' => '10']);
        $p2 = Produit::factory()->create(['quantite' => '5']);
        $donnees = fn (Produit $p, int $qte) => [
            'num_reception' => 1, 'num_produit' => $p->id_prod, 'nom_produit' => 'X', 'qte_commande' => 20,
            'qte_receptionne' => $qte, 'unite_mesure' => 'Boîte', 'prix_total' => 10,
        ];

        $this->post('/receptions', $donnees($p1, 20))->assertSessionHas('success');
        $this->assertEquals(30, $p1->fresh()->quantite);

        $this->put('/receptions/' . Reception::first()->id, $donnees($p2, 7));
        $this->assertEquals([10, 12], [$p1->fresh()->quantite, $p2->fresh()->quantite]);

        $this->delete('/receptions/' . Reception::first()->id);
        $this->assertEquals(5, $p2->fresh()->quantite);
    }

    public function test_commande_au_centime_et_total_calcule(): void
    {
        $this->postJson('/commandes', [
            'num_cmd' => 'C1', 'date_creation' => '2026-01-01', 'num_produit' => 'P', 'nom_produit' => 'X',
            'prix_unit' => 2.5, 'qte' => 3, 'unite_mesure' => 'Boîte', 'prix_total' => '1',
        ])->assertRedirect('/commandes');
        $this->assertDatabaseHas('commandes', ['num_cmd' => 'C1', 'prix_total' => '7.5']);
    }

    public function test_alertes_de_stock(): void
    {
        Produit::factory()->create(['quantite' => '9', 'seuil_min' => '10', 'date_expiration' => now()->addYear()->toDateString()]);
        Produit::factory()->create(['quantite' => '90', 'seuil_min' => '10', 'date_expiration' => now()->subDay()->toDateString()]);

        $this->get('/dashboard')->assertInertia(fn (Assert $p) => $p
            ->where('alertes_stock.stock_faible', 1)->where('alertes_stock.perimes', 1));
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
}
