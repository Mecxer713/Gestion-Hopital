<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Services;

use App\Models\Commande;
use App\Models\Produit;
use App\Models\Reception;
use Illuminate\Support\Facades\DB;

class StockService
{
    public function createCommande(array $data): Commande
    {
        return Commande::create($data);
    }

    public function updateCommande(Commande $commande, array $data): Commande
    {
        $commande->update($data);

        return $commande;
    }

    public function deleteCommande(Commande $commande)
    {
        return $commande->delete();
    }

    /** Enregistre une réception ; retourne false si le produit est introuvable en stock. */
    public function creerReception(array $data): bool
    {
        return DB::transaction(function () use ($data) {
            Reception::create($data);

            return $this->ajuster($data['num_produit'], (int) $data['qte_receptionne']);
        });
    }

    /** Annule l'ancien mouvement puis applique le nouveau, même si le produit a changé. */
    public function modifierReception(Reception $reception, array $data): bool
    {
        return DB::transaction(function () use ($reception, $data) {
            $ancienProduit = $reception->num_produit;
            $ancienneQte = (int) $reception->qte_receptionne;
            $nouvelleQte = (int) $data['qte_receptionne'];

            $reception->update($data);

            if ($ancienProduit === $data['num_produit']) {
                return $this->ajuster($ancienProduit, $nouvelleQte - $ancienneQte);
            }

            $this->ajuster($ancienProduit, -$ancienneQte);

            return $this->ajuster($data['num_produit'], $nouvelleQte);
        });
    }

    public function supprimerReception(Reception $reception): void
    {
        DB::transaction(function () use ($reception) {
            $this->ajuster($reception->num_produit, -(int) $reception->qte_receptionne);
            $reception->delete();
        });
    }

    private function ajuster(string $idProd, int $delta): bool
    {
        // Verrou : deux réceptions simultanées ne s'écrasent pas.
        $produit = Produit::where('id_prod', $idProd)->lockForUpdate()->first();

        // Le stock ne descend jamais sous zéro.
        return (bool) $produit?->update([
            'quantite' => (string) max(0, (int) $produit->quantite + $delta),
        ]);
    }
}
