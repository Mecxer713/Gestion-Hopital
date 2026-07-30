<?php

namespace App\Services;

use App\Models\Commande;
use App\Models\Produit;

class StockService
{
    /**
     * Create a new Commande.
     *
     * @param array $data
     * @return Commande
     */
    public function createCommande(array $data): Commande
    {
        // Future logic: e.g., checking if product exists, updating expected stock, etc.
        return Commande::create($data);
    }

    /**
     * Update an existing Commande.
     *
     * @param Commande $commande
     * @param array $data
     * @return Commande
     */
    public function updateCommande(Commande $commande, array $data): Commande
    {
        $commande->update($data);
        return $commande;
    }

    /**
     * Delete a Commande.
     *
     * @param Commande $commande
     * @return bool|null
     */
    public function deleteCommande(Commande $commande)
    {
        // Future logic: reverting expected stock, etc.
        return $commande->delete();
    }
}
