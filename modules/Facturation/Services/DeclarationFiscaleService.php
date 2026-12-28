<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Services;

use Illuminate\Support\Facades\Log;
use KongoConnect\Sdk\Facades\KongoConnect;
use KongoConnect\Sdk\Models\FiscalTransactionRequest;
use Modules\Facturation\Models\Facture;
use Modules\Facturation\Models\FactureLigne;

class DeclarationFiscaleService
{
    /** @return array{taxe_nom: string, taxe_taux: float, montant_ht: float, montant_taxe: float, montant_ttc: float} */
    public function taxes(Facture $facture): array
    {
        $fiscal = $facture->proprietaite?->fiscal_settings ?? [];
        $taux = ($fiscal['tva_enabled'] ?? false) ? (float) ($fiscal['tva_rate'] ?? 16) : 0.0;
        $ttc = (float) $facture->montant_total;
        $ht = round($ttc / (1 + $taux / 100), 2);

        return [
            'taxe_nom' => $fiscal['tax_name'] ?? 'TVA',
            'taxe_taux' => $taux,
            'montant_ht' => $ht,
            'montant_taxe' => round($ttc - $ht, 2),
            'montant_ttc' => $ttc,
        ];
    }

    /** Déclare une facture soldée. Une panne n'empêche jamais l'encaissement. */
    public function declarer(Facture $facture): void
    {
        if ($facture->kongo_code_dgi) {
            return;
        }

        try {
            $nif = $facture->proprietaite?->fiscal_settings['nif'] ?? config('kongoconnect.nif', '');
            if (empty($nif)) {
                Log::warning('KongoFiscal: NIF non configuré. Configurez-le dans Settings > Fiscal > NIF.');

                return;
            }

            $taux = $this->taxes($facture)['taxe_taux'];

            KongoConnect::init();
            $response = KongoConnect::sendTransaction(new FiscalTransactionRequest(
                transactionId: 'TX-' . $facture->id . '-' . time(),
                payload: [
                    'nif'  => $nif,
                    'type' => 'FV',
                    'mode' => 'TTC',
                    'rn'   => $facture->num_facture,
                    'isf'  => substr($facture->num_facture, 0, 10),
                    'items' => $facture->lignes->values()->map(fn (FactureLigne $ligne, int $i) => [
                        'code'     => str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                        'name'     => $ligne->libelle,
                        'quantity' => (float) $ligne->quantite,
                        'price'    => round((float) $ligne->prix_unitaire / (1 + $taux / 100), 2),
                        'taxGroup' => 'A',
                    ])->all(),
                    'operator' => ['name' => auth()->user()?->name ?? 'Admin'],
                ]
            ));
            Log::info("KongoFiscal : réponse reçue pour la facture {$facture->id}");

            if (is_array($response)) {
                $facture->update(collect(['isf', 'qr_code', 'code_dgi', 'nid', 'compteurs', 'heure'])
                    ->mapWithKeys(fn ($cle) => ["kongo_{$cle}" => $response[$cle] ?? $response['data'][$cle] ?? null])->all());
            }
        } catch (\Throwable $e) {
            Log::error("KongoFiscal Error for Facture {$facture->id}: " . $e->getMessage());
        }
    }
}
