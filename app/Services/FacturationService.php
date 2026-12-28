<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Services;

use App\Models\Facture;
use App\Models\Proprietaite;
use Illuminate\Support\Facades\DB;

class FacturationService
{
    /**
     * Create a new Facture.
     *
     * @param array $data
     * @return Facture
     */
    public function createFacture(array $data): Facture
    {
        return Facture::create($data);
    }

    /**
     * Update an existing Facture.
     *
     * @param Facture $facture
     * @param array $data
     * @return Facture
     */
    public function updateFacture(Facture $facture, array $data): Facture
    {
        $facture->update($data);
        return $facture;
    }

    /**
     * Delete a Facture.
     *
     * @param Facture $facture
     * @return bool|null
     */
    public function deleteFacture(Facture $facture)
    {
        return $facture->delete();
    }

    /**
     * Handle PDF generation tracking logic for a Facture.
     *
     * @param Facture $facture
     * @return array
     */
    public function preparePdfData(Facture $facture): array
    {
        $hopital = $facture->proprietaite;
        $fiscal = $hopital?->fiscal_settings ?? [];
        $taux = ($fiscal['tva_enabled'] ?? false) ? (float) ($fiscal['tva_rate'] ?? 16) : 0.0;
        $ttc = (float) $facture->montant_total;
        $ht = round($ttc / (1 + $taux / 100), 2);

        // Incrémenter le compteur d'impression
        $facture->increment('print_count');
        $facture->refresh();

        // Première impression = original, suivantes = DUPLICATA
        $isDuplicate = $facture->print_count > 1;

        return [
            'facture'      => $facture,
            'is_duplicate' => $isDuplicate,
            'print_count'  => $facture->print_count,
            'hopital'      => $hopital,
            'documents'    => $hopital?->document_settings ?? [],
            'devise'       => $this->devise($facture),
            'taxe_nom'     => $fiscal['tax_name'] ?? 'TVA',
            'taxe_taux'    => $taux,
            'montant_ht'   => $ht,
            'montant_taxe' => round($ttc - $ht, 2),
            'montant_ttc'  => $ttc,
        ];
    }

    /** Devise de la facture, ou devise par défaut de l'hôpital pour les anciennes factures. */
    public function devise(Facture $facture): string
    {
        return $facture->devise ?: $this->deviseParDefaut($facture->proprietaite);
    }

    public function deviseParDefaut(?Proprietaite $hopital): string
    {
        return $hopital?->financial_settings['default_currency'] ?? 'USD';
    }

    /** @return array<int, string> */
    public function devisesAutorisees(?Proprietaite $hopital): array
    {
        return array_values(array_unique([
            $this->deviseParDefaut($hopital),
            ...($hopital?->financial_settings['allowed_currencies'] ?? ['USD', 'CDF', 'EUR']),
        ]));
    }

    /**
     * Passe la facture à « Payée ». Retourne false si elle ne l'était déjà plus
     * « En attente » (double clic, deux guichets, retour GoPay répété).
     */
    public function marquerPayee(Facture $facture): bool
    {
        return DB::transaction(function () use ($facture) {
            $verrouillee = Facture::lockForUpdate()->findOrFail($facture->id);

            if ($verrouillee->statut !== 'En attente') {
                return false;
            }

            $facture->update(['statut' => 'Payée', 'devise' => $this->devise($facture)]);

            return true;
        });
    }
}
