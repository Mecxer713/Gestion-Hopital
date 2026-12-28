<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Services;

use App\Models\Facture;
use Illuminate\Support\Facades\Log;
use Mecxer713\GoPay\DTO\PaymentResponse;
use Mecxer713\GoPay\Facades\GoPay;

class PaiementGoPayService
{
    private const STATUTS_PAYES = ['success', 'completed'];

    public function initier(Facture $facture, string $devise, string $telephone): PaymentResponse
    {
        // L'identifiant de la facture rend la référence unique entre hôpitaux.
        $reference = "{$facture->num_facture}_{$facture->id}_" . time();

        $facture->update(['devise' => $devise, 'transaction_reference' => $reference]);

        $response = GoPay::initPayment((float) $facture->montant_total, $devise, $telephone, $reference);

        if ($response->transId) {
            $facture->update(['gopay_trans_id' => $response->transId]);
        }

        return $response;
    }

    /** Interroge GoPay ; en cas de doute (panne, montant différent), répond non. */
    public function estPayee(Facture $facture): bool
    {
        if (! $facture->transaction_reference) {
            return false;
        }

        try {
            $response = GoPay::checkPayment($facture->transaction_reference);
        } catch (\Throwable $e) {
            Log::error("GoPay Check Error (facture {$facture->id}): " . $e->getMessage());

            return false;
        }

        if (! $response->isSuccessful() || ! in_array(strtolower((string) $response->transactionStatus), self::STATUTS_PAYES, true)) {
            return false;
        }

        $montantOk = $response->amount === null
            || abs((float) $response->amount - (float) $facture->montant_total) < 0.01;
        $deviseOk = $response->currency === null
            || strcasecmp($response->currency, (string) $facture->devise) === 0;

        if (! $montantOk || ! $deviseOk) {
            Log::warning("GoPay: montant ou devise inattendu pour la facture {$facture->id}", [
                'recu' => "{$response->amount} {$response->currency}",
            ]);
        }

        return $montantOk && $deviseOk;
    }
}
