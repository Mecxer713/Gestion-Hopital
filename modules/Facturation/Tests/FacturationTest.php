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
use KongoConnect\Sdk\Models\FiscalTransactionRequest;
use Modules\Facturation\Models\Facture;
use Modules\Facturation\Models\Paiement;
use Modules\Facturation\Models\ReleveEntreprise;
use Modules\Facturation\Models\SessionCaisse;
use Modules\Facturation\Models\Tarif;
use Modules\Facturation\Services\DeclarationFiscaleService;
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
        $this->post('/entreprises', ['nom_entrep' => 'Mines SA', 'type' => 'Entreprise', 'taux_prise_en_charge' => 80, 'actif' => true])->assertSessionHasNoErrors();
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
        $this->assertEquals([8, 1], [$releve->montant, $releve->lignes()->count()]);
        $this->post("/entreprises/{$entreprise->id}/releves", ['mois' => now()->format('Y-m')])->assertSessionHasErrors('mois');
        $this->get("/entreprises/{$entreprise->id}")->assertOk();
        $this->get("/releves/{$releve->id}/pdf")->assertOk();

        $this->post("/releves/{$releve->id}/regler", ['date' => now()->toDateString(), 'reference' => 'V1'])->assertSessionHasNoErrors();
        $this->assertSame('Payé', $releve->fresh()->statut);
        $this->delete("/releves/{$releve->id}")->assertSessionHasErrors('releve');
        $this->get('/dashboard')->assertInertia(fn (Assert $p) => $p->where('stats.revenus.USD', 10));
    }

    public function test_programme_gratuit_puis_deux_couvertures(): void
    {
        $this->agent('Comptable');
        $payeur = fn (string $nom, string $type, float $taux) => Entreprise::create(['nom_entrep' => $nom, 'type' => $type, 'taux_prise_en_charge' => $taux, 'telephone' => '', 'adresse' => '']);
        $programme = $payeur('Programme maternité', 'Programme public', 0);
        $mutuelle = $payeur('Mutuelle', 'Mutuelle', 50);
        $assurance = $payeur('Assurance', 'Assurance', 80);
        $patient = $this->patient(['type_pat' => 'Abonné', 'entreprise_id' => $mutuelle->id]);
        $this->post("/patients/{$patient->id}/couvertures", ['entreprise_id' => $assurance->id, 'num_affilie' => 'A-77', 'ordre' => 2])->assertSessionHasNoErrors();
        $this->post("/patients/{$patient->id}/couvertures", ['entreprise_id' => $payeur('Expirée', 'Assurance', 100)->id, 'ordre' => 1, 'fin' => now()->subDay()->toDateString()]);

        $this->post('/tarifs', ['libelle' => 'Accouchement', 'categorie' => 'Acte', 'prix' => 100, 'devise' => 'USD', 'programme_id' => $programme->id])->assertSessionHasNoErrors();
        $facture = $this->facturer($patient, [['tarif_id' => Tarif::first()->id, 'quantite' => 1], self::LIBRE]);

        // 100 au programme ; sur les 10 restants : 5 à la mutuelle, puis l'assurance limitée au reste.
        $this->assertSame([100.0, 5.0, 5.0], $facture->payeurs->pluck('montant')->all());
        $this->assertSame('A-77', $facture->payeurs->last()->num_affilie);
        $this->assertSame([0.0, 'Payée'], [$facture->solde, $facture->statut]);
        $this->get("/patients/{$patient->id}/couvertures")->assertOk();
        $this->post("/entreprises/{$assurance->id}/releves", ['mois' => now()->format('Y-m')])->assertSessionHasNoErrors();
        $this->assertEquals(5, ReleveEntreprise::first()->montant);
        $this->get('/releves/' . ReleveEntreprise::first()->id . '/pdf')->assertOk();
    }

    public function test_avoir_et_remboursement(): void
    {
        $this->agent('Comptable', ['USD' => 5]);
        $entreprise = Entreprise::create(['nom_entrep' => 'Mines', 'taux_prise_en_charge' => 50, 'telephone' => '', 'adresse' => '']);
        $facture = $this->facturer($this->patient(['type_pat' => 'Abonné', 'entreprise_id' => $entreprise->id]), [self::LIBRE]);
        $this->post("/factures/{$facture->id}/avoir", ['motif' => 'Erreur'])->assertSessionHasErrors('facture');
        $this->post("/factures/{$facture->id}/checkout", ['payment_method' => 'cash']);
        $this->post("/entreprises/{$entreprise->id}/releves", ['mois' => now()->format('Y-m')])->assertSessionHasNoErrors();

        $this->post("/factures/{$facture->id}/avoir", ['motif' => 'Erreur de patient'])->assertSessionHasNoErrors();
        $avoir = $facture->fresh()->avoir;
        $this->assertSame(['AV-000001', 'À rembourser', -10.0, 'Créditée'], [$avoir->num_facture, $avoir->statut, (float) $avoir->montant_total, $facture->fresh()->statut]);
        $this->post("/factures/{$facture->id}/avoir", ['motif' => 'Encore'])->assertSessionHasErrors('facture');
        $this->get("/factures/{$avoir->id}")->assertOk();
        $this->get("/factures/{$avoir->id}/pdf")->assertOk();

        $this->post("/factures/{$avoir->id}/rembourser", ['mode' => 'Espèces'])->assertSessionHasNoErrors();
        $this->post("/factures/{$avoir->id}/rembourser", ['mode' => 'Espèces'])->assertSessionHasErrors('facture');
        $this->assertSame('Remboursée', $avoir->fresh()->statut);
        $this->post('/caisse/fermer', ['compte' => ['USD' => 5]])->assertSessionHasNoErrors(); // 5 + 5 - 5

        // La part déjà relevée est déduite du relevé suivant.
        $this->post("/entreprises/{$entreprise->id}/releves", ['mois' => now()->format('Y-m')])->assertSessionHasErrors('mois');
        $this->facturer(Patient::first(), [['categorie' => 'Autre', 'libelle' => 'Acte', 'quantite' => 1, 'prix_unitaire' => 40]]);
        $this->post("/entreprises/{$entreprise->id}/releves", ['mois' => now()->format('Y-m')])->assertSessionHasNoErrors();
        $this->assertEquals(15, ReleveEntreprise::latest('id')->first()->montant);
    }

    public function test_payer_en_francs_une_facture_en_dollars(): void
    {
        $this->agent('Comptable');
        $facture = $this->facturer($this->patient(), [['categorie' => 'Autre', 'libelle' => 'Acte', 'quantite' => 1, 'prix_unitaire' => 3.33]]);
        $payer = fn (float $montant) => $this->post("/factures/{$facture->id}/checkout", ['payment_method' => 'cash', 'montant' => $montant, 'devise_recue' => 'CDF']);
        $payer(1000)->assertSessionHasErrors('devise_recue');

        $this->post('/caisse/taux', ['de' => 'USD', 'vers' => 'CDF', 'taux' => 2850])->assertSessionHasNoErrors();
        $this->get("/factures/{$facture->id}/checkout")->assertInertia(fn (Assert $p) => $p->where('equivalents.CDF.montant', 9491));
        $payer(9492)->assertSessionHasErrors('montant');
        $payer(2850)->assertSessionHasNoErrors();
        $this->assertSame(2.33, $facture->fresh()->solde);
        $payer(6641)->assertSessionHasNoErrors();
        $this->assertSame([0.0, 'Payée'], [$facture->fresh()->solde, $facture->fresh()->statut]);
        $this->get('/paiements/' . $facture->paiements()->first()->id . '/recu')->assertOk();
        $this->post('/caisse/fermer', ['compte' => ['CDF' => 9491]])->assertSessionHasNoErrors();
    }

    public function test_groupes_de_taxe_et_nouvel_essai_de_declaration(): void
    {
        $this->hopitalA->update(['fiscal_settings' => ['nif' => 'A1', 'tva_enabled' => false, 'groupe_defaut' => 'A', 'groupes_taxe' => [['code' => 'B', 'libelle' => 'Taxable', 'taux' => 16]]]]);
        $client = new class extends DeclarationFiscaleService
        {
            public array $envois = [];

            public bool $panne = true;

            protected function envoyer(FiscalTransactionRequest $demande): mixed
            {
                $this->envois[] = $demande->payload;

                return $this->panne ? throw new \RuntimeException('panne') : ['code_dgi' => 'DGI-' . count($this->envois)];
            }
        };
        $this->app->instance(DeclarationFiscaleService::class, $client);
        $this->agent('Comptable');
        $this->post('/tarifs', ['libelle' => 'Chambre VIP', 'categorie' => 'Autre', 'prix' => 116, 'devise' => 'USD', 'groupe_taxe' => 'B'])->assertSessionHasNoErrors();
        $facture = $this->facturer($this->patient(), [['tarif_id' => Tarif::first()->id, 'quantite' => 1], self::LIBRE]);

        $taxes = $client->taxes($facture->fresh());
        $this->assertSame([['A', 0.0], ['B', 16.0]], array_map(fn ($d) => [$d['groupe'], $d['taxe']], $taxes['detail']));

        $this->post("/factures/{$facture->id}/checkout", ['payment_method' => 'cash'])->assertSessionHasNoErrors();
        $this->assertNotNull($facture->fresh()->declaration_echec_le);

        $client->panne = false;
        $this->artisan('factures:declarer')->assertSuccessful();
        $this->assertSame(['DGI-2', null], [$facture->fresh()->kongo_code_dgi, $facture->fresh()->declaration_echec_le]);
        $this->assertSame(['B', 'A'], array_column($client->envois[1]['items'], 'taxGroup'));

        $this->post("/factures/{$facture->id}/avoir", ['motif' => 'Erreur'])->assertSessionHasNoErrors();
        $this->assertSame(['FA', 'DGI-2'], [$client->envois[2]['type'], $client->envois[2]['reference']]);
        $this->assertSame('DGI-3', $facture->fresh()->avoir->kongo_code_dgi);
    }
}
