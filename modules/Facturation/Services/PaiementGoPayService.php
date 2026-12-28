<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Mecxer713\GoPay\DTO\PaymentResponse;
use Mecxer713\GoPay\Facades\GoPay;
use Modules\Facturation\Models\Facture;
use Modules\Facturation\Models\TransactionGoPay;

class PaiementGoPayService
{
    private const STATUTS_PAYES = ['success', 'completed'];

    public function __construct(private FacturationService $facturation) {}

    public function initier(Facture $facture, float $montant, string $telephone): PaymentResponse
    {
        $devise = $this->facturation->devise($facture);
        // L'identifiant de la facture rend la référence unique entre hôpitaux.
        $reference = "{$facture->num_facture}_{$facture->id}_" . time() . Str::lower(Str::random(4));

        // La tentative est gardée avant l'appel : un paiement ne peut pas se perdre.
        $transaction = $facture->transactionsGoPay()->create([
            'reference' => $reference, 'montant' => $montant, 'devise' => $devise,
        ]);
        $facture->update(['transaction_reference' => $reference]);

        $response = GoPay::initPayment($montant, $devise, $telephone, $reference);

        if ($response->transId) {
            $transaction->update(['trans_id' => $response->transId]);
            $facture->update(['gopay_trans_id' => $response->transId]);
        }

        return $response;
    }

    /**
     * Interroge GoPay pour chaque tentative non confirmée de la facture et
     * enregistre celles qui ont abouti. Retourne le nombre de paiements ajoutés.
     */
    public function synchroniser(Facture $facture, ?User $user): int
    {
        $ajoutes = 0;
        foreach ($facture->transactionsGoPay()->whereNull('confirmee_le')->get() as $transaction) {
            if (! $this->estPayee($transaction)) {
                continue;
            }
            if ($this->facturation->enregistrerGoPay($facture, (float) $transaction->montant, $transaction->reference, $user)) {
                $ajoutes++;
            }
            $transaction->update(['confirmee_le' => now()]);
        }

        return $ajoutes;
    }

    /** En cas de doute (panne, montant ou devise différents), répond non. */
    private function estPayee(TransactionGoPay $transaction): bool
    {
        try {
            $response = GoPay::checkPayment($transaction->reference);
        } catch (\Throwable $e) {
            Log::error("GoPay Check Error (facture {$transaction->facture_id}): " . $e->getMessage());

            return false;
        }

        if (! $response->isSuccessful() || ! in_array(strtolower((string) $response->transactionStatus), self::STATUTS_PAYES, true)) {
            return false;
        }

        $montantOk = $response->amount === null || abs((float) $response->amount - (float) $transaction->montant) < 0.01;
        $deviseOk = $response->currency === null || strcasecmp($response->currency, $transaction->devise) === 0;

        if (! $montantOk || ! $deviseOk) {
            Log::warning("GoPay: montant ou devise inattendu pour la facture {$transaction->facture_id}", [
                'recu' => "{$response->amount} {$response->currency}",
            ]);
        }

        return $montantOk && $deviseOk;
    }
}
