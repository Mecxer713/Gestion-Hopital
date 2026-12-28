<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Logistique\Tests;

use Modules\Logistique\Models\DemandeMateriel;
use Modules\Logistique\Models\Equipement;
use Modules\Logistique\Models\Maintenance;
use Modules\Stock\Models\Produit;
use Tests\Feature\HospitalTestCase;

class LogistiqueTest extends HospitalTestCase
{
    public function test_panne_reparation_et_entretien_periodique(): void
    {
        $gestion = $this->utilisateur('Responsable RH', $this->hopitalA);
        $this->actingAs($gestion)->post('/equipements', ['code' => 'ECG-1', 'nom' => 'Électrocardiographe', 'categorie' => 'Biomédical', 'entretien_mois' => 6])->assertSessionHasNoErrors();
        $e = Equipement::sole();
        $entretien = Maintenance::sole();
        $this->assertSame(today()->addMonthsNoOverflow(6)->toDateString(), $entretien->prevue_le->toDateString());

        $this->actingAs($this->utilisateur('Infirmier', $this->hopitalA))->post("/equipements/{$e->id}/maintenances", ['type' => 'Panne', 'description' => 'Ne s\'allume plus'])->assertSessionHasNoErrors();
        $this->assertSame('En panne', $e->fresh()->statut);
        $this->assertSame(1, $gestion->notifications()->count());
        $panne = Maintenance::where('type', 'Panne')->sole();
        $this->patch("/maintenances/{$panne->id}", [])->assertForbidden();
        $fait = ['faite_le' => today()->toDateString(), 'intervenant' => 'Atelier', 'resultat' => 'Fusible changé'];
        $this->actingAs($gestion)->patch("/maintenances/{$panne->id}", $fait)->assertSessionHasNoErrors();
        $this->assertSame('En service', $e->fresh()->statut);
        $this->patch("/maintenances/{$entretien->id}", $fait)->assertSessionHasNoErrors();
        $this->assertSame(1, Maintenance::whereNull('faite_le')->count()); // le suivant est déjà prévu
        $this->get("/equipements/{$e->id}")->assertOk();
    }

    public function test_un_service_demande_et_le_stock_sert(): void
    {
        $produit = fn (string $code, string $nature) => Produit::create(['proprietaite_id' => $this->hopitalA->id, 'id_prod' => $code, 'designation_prod' => $code, 'nature' => $nature, 'unite_mesure' => 'Boîte', 'prix_unitaire' => 1, 'quantite' => 10,
            'date_expiration' => now()->addYear()->toDateString(), 'nom_fournisseur' => 'x', 'localisation' => 'x', 'seuil_min' => 1, 'seuil_max' => 100]);
        [$gants, $sirop] = [$produit('GANTS', 'Consommable'), $produit('SIROP', 'Médicament')];

        $this->actingAs($this->utilisateur('Infirmier', $this->hopitalA));
        $this->post('/demandes-materiel', ['lignes' => [['produit_id' => $sirop->id, 'quantite' => 1]]])->assertSessionHasErrors('lignes.0.produit_id');
        $this->post('/demandes-materiel', ['lignes' => [['produit_id' => $gants->id, 'quantite' => 12]]])->assertSessionHasNoErrors();
        $demande = DemandeMateriel::sole();
        $this->patch("/demandes-materiel/{$demande->id}", ['servies' => [$gants->id => 8]])->assertForbidden();

        $this->actingAs($this->utilisateur('Pharmacien', $this->hopitalA));
        $this->patch("/demandes-materiel/{$demande->id}", ['servies' => [$gants->id => 12]])->assertSessionHasErrors();
        $this->assertEquals(10, $gants->fresh()->quantite);
        $this->patch("/demandes-materiel/{$demande->id}", ['servies' => [$gants->id => 8]])->assertSessionHasNoErrors();
        $this->assertEquals(2, $gants->fresh()->quantite);
        $this->assertSame('Servie en partie', $demande->fresh()->statut);
        $this->patch("/demandes-materiel/{$demande->id}", ['servies' => [$gants->id => 1]])->assertSessionHasErrors('demande');
        $this->get('/demandes-materiel')->assertOk();
    }
}
