<?php

namespace App\Services;

use App\Models\Facture;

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
        // Incrémenter le compteur d'impression
        $facture->increment('print_count');
        $facture->refresh();

        // Première impression = original, suivantes = DUPLICATA
        $isDuplicate = $facture->print_count > 1;

        return [
            'facture'      => $facture,
            'is_duplicate' => $isDuplicate,
            'print_count'  => $facture->print_count,
        ];
    }
}
