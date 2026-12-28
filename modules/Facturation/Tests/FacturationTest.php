<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Tests;

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Facturation\Models\Facture;
use Modules\Facturation\Models\Paiement;
use Modules\Facturation\Models\ReleveEntreprise;
use Modules\Facturation\Models\SessionCaisse;
use Modules\Facturation\Models\Tarif;
use Modules\Patients\Models\Entreprise;
use Modules\Patients\Models\Patient;
use Tests\Feature\HospitalTestCase;

class FacturationTest extends HospitalTestCase
{
    private const LIBRE = ['categorie' => 'Autre', 'libelle' => 'Pansement', 'quantite' => 2, 'prix_unitaire' => 5];

    private function patient(array $plus = []): Patient
    {
        return Patient::create(['nom_pat' => 'Mukendi Paul', 'age_pat' => 40, 'adresse_pat' => 'x', 'tel_pat' => '0', 'type_pat' => 'Privé', 'proprietaite_id' => $this->hopitalA->id, ...$plus]);
    }

    private function facturer(Patient $patient, array $lignes, array $plus = []): Facture
    {
        $this->post('/factures', ['date_facture' => now()->toDateString(), 'patient_id' => $patient->id, 'devise' => 'USD', 'lignes' => $lignes, ...$plus])
            ->assertSessionHasNoErrors();

        return Facture::latest('id')->first();
    }

    private function agent(string $role, array $fonds = []): User
    {
        $this->actingAs($user = $this->utilisateur($role, $this->hopitalA));
        $this->post('/caisse/ouvrir', ['fonds' => $fonds])->assertSessionHasNoErrors();

        return $user;
    }

    public function test_facture_a_plusieurs_lignes_au_prix_de_la_grille(): void
    {
        $this->actingAs($this->utilisateur('Comptable', $this->hopitalA));
        $this->post('/tarifs', ['libelle' => 'Consultation', 'categorie' => 'Consultation', 'prix' => 20, 'devise' => 'USD', 'actif' => true])->assertSessionHasNoErrors();
        $tarif = Tarif::first();

        // Le prix envoyé par le navigateur est ignoré quand un tarif est choisi.
        $facture = $this->facturer($this->patient(), [['tarif_id' => $tarif->id, 'quantite' => 1, 'prix_unitaire' => 1], self::LIBRE]);

        $this->assertSame(['FAC-000001', 'En attente', 30.0, 2], [$facture->num_facture, $facture->statut, (float) $facture->montant_total, $facture->lignes()->count()]);
        $this->get("/factures/{$facture->id}")->assertOk();
        $this->get("/factures/{$facture->id}/edit")->assertOk();
        $this->post('/factures', ['date_facture' => now()->toDateString(), 'nom_patient' => 'X', 'devise' => 'CDF', 'lignes' => [['tarif_id' => $tarif->id, 'quantite' => 1]]])
            ->assertSessionHasErrors('lignes');

        $autre = Tarif::withoutEvents(fn () => Tarif::create(['libelle' => 'B', 'categorie' => 'Autre', 'prix' => 1, 'devise' => 'USD', 'proprietaite_id' => $this->hopitalB->id]));
        $this->post('/factures', ['date_facture' => now()->toDateString(), 'nom_patient' => 'X', 'devise' => 'USD', 'lignes' => [['tarif_id' => $autre->id, 'quantite' => 1]]])
            ->assertSessionHasErrors('lignes.0.tarif_id');
    }

    public function test_acomptes_recus_et_cloture_de_caisse(): void
    {
        $this->actingAs($this->utilisateur('Réceptionniste', $this->hopitalA));
        $facture = $this->facturer($this->patient(), [self::LIBRE]);
        $payer = fn ($montant) => $this->post("/factures/{$facture->id}/checkout", ['payment_method' => 'cash', 'montant' => $montant]);

        $payer(4)->assertSessionHasErrors('caisse');
        $this->post('/caisse/ouvrir', ['fonds' => ['USD' => 50]]);
        $this->post('/caisse/ouvrir')->assertSessionHasErrors('caisse');

        $payer(4)->assertSessionHasNoErrors();
        $this->assertSame(['Partielle', 6.0], [$facture->fresh()->statut, $facture->fresh()->solde]);
        $this->get("/factures/{$facture->id}/edit")->assertRedirect("/factures/{$facture->id}");
        $payer(7)->assertSessionHasErrors('montant');
        $payer(6)->assertSessionHasNoErrors();
        $this->assertSame('Payée', $facture->fresh()->statut);
        $this->get('/paiements/' . Paiement::first()->id . '/recu')->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->get('/caisse')->assertInertia(fn (Assert $p) => $p->where('session.encaissements', 2)->missing('session.attendu'));
        $this->post('/caisse/fermer', ['compte' => ['USD' => 58]])->assertSessionHasErrors('note');
        $this->post('/caisse/fermer', ['compte' => ['USD' => 58], 'note' => 'Erreur de monnaie'])->assertSessionHasNoErrors();
        $session = SessionCaisse::first();
        $this->assertEquals([60, 58, -2], [$session->attendu['USD'], $session->compte['USD'], $session->ecart['USD']]);
        $this->get('/dashboard')->assertInertia(fn (Assert $p) => $p->where('stats.revenus.USD', 10));
    }

    public function test_annulations(): void
    {
        $this->agent('Admin');
        $facture = $this->facturer($this->patient(), [self::LIBRE]);
        $this->post("/factures/{$facture->id}/checkout", ['payment_method' => 'cash']);
        $paiement = Paiement::first();

        $this->patch("/factures/{$facture->id}/annuler")->assertSessionHasErrors('facture');
        $this->patch("/paiements/{$paiement->id}/annuler")->assertSessionHasErrors('motif');
        $this->patch("/paiements/{$paiement->id}/annuler", ['motif' => 'Erreur'])->assertSessionHasNoErrors();
        $this->assertSame(['En attente', 10.0], [$facture->fresh()->statut, $facture->fresh()->solde]);
        $this->patch("/factures/{$facture->id}/annuler")->assertSessionHasNoErrors();
        $this->assertSame('Annulée', $facture->fresh()->statut);

        $autre = $this->facturer($this->patient(), [self::LIBRE]);
        $this->post("/factures/{$autre->id}/checkout", ['payment_method' => 'cash']);
        $this->post('/caisse/fermer', ['compte' => ['USD' => 10]])->assertSessionHasNoErrors();
        $this->patch('/paiements/' . Paiement::latest('id')->first()->id . '/annuler', ['motif' => 'Trop tard'])->assertSessionHasErrors('paiement');

        $this->actingAs($this->utilisateur('Réceptionniste', $this->hopitalA))->patch("/factures/{$autre->id}/annuler")->assertForbidden();
    }

    public function test_convention_et_releve_mensuel(): void
    {
        $this->agent('Comptable');
        $this->post('/entreprises', ['nom_entrep' => 'Mines SA', 'taux_prise_en_charge' => 80, 'actif' => true])->assertSessionHasNoErrors();
        $entreprise = Entreprise::first();
        $patient = $this->patient(['type_pat' => 'Abonné', 'entreprise_id' => $entreprise->id]);
        $this->assertSame('Mines SA', $patient->entreprise);

        $facture = $this->facturer($patient, [self::LIBRE]);
        $this->assertSame([8.0, 2.0], [(float) $facture->part_entreprise, $facture->solde]);
        $sans = $this->facturer($patient, [self::LIBRE], ['convention' => false]);
        $this->assertSame(10.0, $sans->solde);
        $this->post("/factures/{$facture->id}/checkout", ['payment_method' => 'cash', 'montant' => 2]);
        $this->assertSame('Payée', $facture->fresh()->statut);

        $this->post("/entreprises/{$entreprise->id}/releves", ['mois' => now()->format('Y-m')])->assertSessionHasNoErrors();
        $releve = ReleveEntreprise::first();
        $this->assertEquals([8, 1], [$releve->montant, $releve->factures()->count()]);
        $this->post("/entreprises/{$entreprise->id}/releves", ['mois' => now()->format('Y-m')])->assertSessionHasErrors('mois');
        $this->get("/entreprises/{$entreprise->id}")->assertOk();
        $this->get("/releves/{$releve->id}/pdf")->assertOk();

        $this->post("/releves/{$releve->id}/regler", ['date' => now()->toDateString(), 'reference' => 'V1'])->assertSessionHasNoErrors();
        $this->assertSame('Payé', $releve->fresh()->statut);
        $this->delete("/releves/{$releve->id}")->assertSessionHasErrors('releve');
        $this->get('/dashboard')->assertInertia(fn (Assert $p) => $p->where('stats.revenus.USD', 10));
    }
}
