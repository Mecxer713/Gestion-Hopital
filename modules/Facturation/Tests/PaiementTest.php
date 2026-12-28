<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Tests;

use Mecxer713\GoPay\DTO\PaymentResponse;
use Mecxer713\GoPay\Facades\GoPay;
use Modules\Facturation\Models\Facture;
use Tests\Feature\HospitalTestCase;

class PaiementTest extends HospitalTestCase
{
    private function facture(array $attributs = []): Facture
    {
        return Facture::factory()->create([
            'statut' => 'En attente', 'montant_total' => 100, 'devise' => 'USD',
            'proprietaite_id' => $this->hopitalA->id, ...$attributs,
        ]);
    }

    private function reponse(string $statut, string $montant = '100', string $devise = 'USD'): PaymentResponse
    {
        return new PaymentResponse(success: true, transactionStatus: $statut, amount: $montant, currency: $devise);
    }

    public function test_la_page_de_succes_ne_suffit_pas_a_payer(): void
    {
        $this->actingAs($this->utilisateur('Comptable', $this->hopitalA));
        GoPay::shouldReceive('checkPayment')->with('REF')->andReturn(
            $this->reponse('pending'),
            $this->reponse('success', '1'),
            $this->reponse('success', '100', 'CDF'),
            $this->reponse('success'),
        );

        $sansReference = $this->facture();
        $this->get("/factures/{$sansReference->id}/payment/success")->assertSessionHas('warning');
        $this->assertSame('En attente', $sansReference->fresh()->statut);

        $facture = $this->facture();
        $facture->transactionsGoPay()->create(['reference' => 'REF', 'montant' => 100, 'devise' => 'USD']);
        for ($i = 0; $i < 3; $i++) {
            $this->get("/factures/{$facture->id}/payment/success");
            $this->assertSame('En attente', $facture->fresh()->statut);
        }

        $this->get("/factures/{$facture->id}/payment/success")->assertSessionHas('success');
        $this->assertSame('Payée', $facture->fresh()->statut);
        $this->get("/factures/{$facture->id}/payment/success");
        $this->assertSame(1, $facture->paiements()->count());
    }

    public function test_paiement_en_especes_garde_la_devise_de_la_facture(): void
    {
        $this->actingAs($this->utilisateur('Comptable', $this->hopitalA));
        $facture = $this->facture();
        $this->post('/caisse/ouvrir');

        $this->post("/factures/{$facture->id}/checkout", ['payment_method' => 'cash', 'devise' => 'CDF'])->assertSessionHas('success');

        $facture->refresh();
        $this->assertSame(['Payée', 'USD'], [$facture->statut, $facture->devise]);
        $this->post("/factures/{$facture->id}/checkout", ['payment_method' => 'cash'])->assertSessionHas('error');
        $this->actingAs($this->utilisateur('Admin', $this->hopitalA))->patch("/factures/{$facture->id}/annuler")->assertSessionHasErrors('facture');
    }

    public function test_initialisation_gopay(): void
    {
        $this->actingAs($this->utilisateur('Comptable', $this->hopitalA));
        $facture = $this->facture();
        GoPay::shouldReceive('initPayment')->once()->withArgs(fn ($m, $d, $t) => $m === 100.0 && $d === 'USD' && $t === '0991234567')
            ->andReturn(new PaymentResponse(success: true, transId: 'T1', url: 'https://pay.example/1'));

        $this->post("/factures/{$facture->id}/checkout", ['payment_method' => 'gopay'])->assertSessionHasErrors('telephone');
        $this->post("/factures/{$facture->id}/checkout", ['payment_method' => 'gopay', 'telephone' => '0991234567'])
            ->assertRedirect('https://pay.example/1');
        $this->assertSame('T1', $facture->fresh()->gopay_trans_id);
    }

    public function test_un_infirmier_ne_peut_pas_encaisser(): void
    {
        $facture = $this->facture();
        $this->actingAs($this->utilisateur('Infirmier', $this->hopitalA))
            ->post("/factures/{$facture->id}/checkout", ['payment_method' => 'cash'])->assertForbidden();
    }

    public function test_le_pdf_porte_l_identite_de_l_hopital_et_la_bonne_taxe(): void
    {
        $this->hopitalA->update(['fiscal_settings' => ['tva_enabled' => true, 'tva_rate' => 16, 'tax_name' => 'TVA']]);
        $this->actingAs($this->utilisateur('Comptable', $this->hopitalA));
        $facture = $this->facture(['montant_total' => 116, 'devise' => 'CDF']);

        $html = view('facturation::facture', app(\Modules\Facturation\Services\FacturationService::class)->preparePdfData($facture))->render();
        $this->assertStringContainsString('Hôpital A', $html);
        $this->assertStringContainsString('100.00 CDF', $html);
        $this->assertStringContainsString('16.00 CDF', $html);
        $this->assertStringNotContainsString('MediCare', $html);
        $this->assertStringNotContainsString('FAVORIX', $html);
        $this->get("/factures/{$facture->id}/pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
    }
}
