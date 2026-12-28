<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Stock\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Stock\Models\Commande;
use Modules\Stock\Models\LotProduit;
use Modules\Stock\Models\Produit;
use Modules\Stock\Models\Reception;

/**
 * Seul endroit qui modifie le stock. `produits.quantite` est toujours la somme
 * des lots, et chaque changement laisse un mouvement.
 */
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

    // ─── Réceptions ──────────────────────────────────────────────────────────────

    /** Enregistre une réception ; retourne false si le produit est introuvable en stock. */
    public function creerReception(array $data): bool
    {
        return DB::transaction(fn () => $this->recevoir(Reception::create($data)));
    }

    /** Retire l'ancien lot puis entre le nouveau, même si le produit a changé. */
    public function modifierReception(Reception $reception, array $data): bool
    {
        return DB::transaction(function () use ($reception, $data) {
            $delta = (int) $data['qte_receptionne'] - (int) $reception->qte_receptionne;
            $lot = LotProduit::where('reception_id', $reception->id)->lockForUpdate()->first();

            // Même produit : on corrige le lot, même s'il est déjà entamé.
            if ($lot && $reception->num_produit === $data['num_produit']) {
                $reception->update($data);
                $lot->fill(['numero_lot' => $data['numero_lot'] ?? null, 'date_peremption' => $data['date_peremption'] ?? null]);
                $this->mouvoir($lot, $delta, 'Entrée', ['motif' => "Correction de la réception {$reception->num_reception}"]);

                return true;
            }

            $this->annulerReception($reception);
            $reception->update($data);

            return $this->recevoir($reception);
        });
    }

    public function supprimerReception(Reception $reception): void
    {
        DB::transaction(function () use ($reception) {
            $this->annulerReception($reception);
            $reception->delete();
        });
    }

    private function recevoir(Reception $reception): bool
    {
        $produit = Produit::where('id_prod', $reception->num_produit)->first();
        if ($produit && (int) $reception->qte_receptionne > 0) {
            $this->entrer($produit, (int) $reception->qte_receptionne, $reception->numero_lot, $reception->date_peremption, "Réception {$reception->num_reception}", $reception->id);
        }

        return (bool) $produit;
    }

    private function annulerReception(Reception $reception): void
    {
        $quantite = (int) $reception->qte_receptionne;
        $motif = ['motif' => "Annulation de la réception {$reception->num_reception}"];

        if ($lot = LotProduit::where('reception_id', $reception->id)->lockForUpdate()->first()) {
            $this->mouvoir($lot, -$quantite, 'Entrée', $motif);
            $lot->update(['reception_id' => null]);

            return;
        }

        // Réception antérieure au suivi par lot : on retire du stock global, périmés compris.
        $produit = Produit::where('id_prod', $reception->num_produit)->first();
        foreach ($produit?->lots()->where('quantite', '>', 0)->lockForUpdate()->oldest('id')->get() ?? [] as $lot) {
            $pris = min($quantite, $lot->quantite);
            $this->mouvoir($lot, -$pris, 'Entrée', $motif);
            $quantite -= $pris;
            if ($quantite === 0) {
                break;
            }
        }
    }

    // ─── Lots ────────────────────────────────────────────────────────────────────

    public function entrer(Produit $produit, int $quantite, ?string $numero, mixed $peremption, string $motif, ?int $receptionId = null, string $type = 'Entrée'): LotProduit
    {
        return DB::transaction(function () use ($produit, $quantite, $numero, $peremption, $motif, $receptionId, $type) {
            $lot = LotProduit::create([
                'proprietaite_id' => $produit->proprietaite_id,
                'produit_id' => $produit->id,
                'reception_id' => $receptionId,
                'numero_lot' => $numero,
                'date_peremption' => $peremption ?: null,
                'quantite' => 0,
            ]);
            $this->mouvoir($lot, $quantite, $type, ['motif' => $motif]);

            return $lot;
        });
    }

    /** Délivrance d'une ligne d'ordonnance. */
    public function delivrer(Produit $produit, int $quantite, int $delivranceId, int $ligneId): void
    {
        $this->prelever($produit, $quantite, 'Délivrance', ['delivrance_id' => $delivranceId, 'ordonnance_ligne_id' => $ligneId]);
    }

    /** Sortie interne, par exemple des consommables pour un service. */
    public function sortir(Produit $produit, int $quantite, string $motif): void
    {
        DB::transaction(fn () => $this->prelever($produit, $quantite, 'Sortie interne', ['motif' => $motif]));
    }

    /** Sort les lots qui périment en premier. Un lot périmé ne sort jamais. */
    private function prelever(Produit $produit, int $quantite, string $type, array $details): void
    {
        $lots = $produit->lots()->disponibles()->lockForUpdate()->get();
        if ($lots->sum('quantite') < $quantite) {
            throw ValidationException::withMessages([
                'lignes' => "Stock insuffisant pour {$produit->designation_prod} : {$lots->sum('quantite')} disponible(s) hors lots périmés.",
            ]);
        }

        foreach ($lots as $lot) {
            $pris = min($quantite, $lot->quantite);
            $this->mouvoir($lot, -$pris, $type, $details);
            $quantite -= $pris;
            if ($quantite === 0) {
                return;
            }
        }
    }

    /**
     * Inventaire : remplace les quantités par ce qui a été compté.
     *
     * @param  array<int, int>  $comptes  quantité comptée par identifiant de lot
     */
    public function inventorier(Produit $produit, array $comptes, string $motif): void
    {
        DB::transaction(function () use ($produit, $comptes, $motif) {
            foreach ($produit->lots()->whereIn('id', array_keys($comptes))->lockForUpdate()->get() as $lot) {
                $this->mouvoir($lot, $comptes[$lot->id] - $lot->quantite, 'Inventaire', ['motif' => $motif]);
            }
        });
    }

    /** @param  array<string, mixed>  $details */
    public function mouvoir(LotProduit $lot, int $delta, string $type, array $details = []): void
    {
        if ($lot->quantite + $delta < 0) {
            throw ValidationException::withMessages([
                'stock' => 'Une partie de ce lot est déjà sortie du stock. Faites plutôt un inventaire.',
            ]);
        }

        $lot->quantite += $delta;
        $lot->save();

        if ($delta !== 0) {
            $lot->produit->mouvements()->create([
                'proprietaite_id' => $lot->proprietaite_id,
                'lot_id' => $lot->id,
                'user_id' => auth()->id(),
                'type' => $type,
                'quantite' => $delta,
                ...$details,
            ]);
        }

        $this->totaliser($lot->produit);
    }

    private function totaliser(Produit $produit): void
    {
        Produit::withTrashed()->lockForUpdate()->find($produit->id); // la somme voit tous les lots validés
        $lots = $produit->lots()->where('quantite', '>', 0);

        $produit->update([
            'quantite' => (string) (clone $lots)->sum('quantite'),
            // Prochaine péremption ; on garde l'ancienne date quand le stock est vide.
            'date_expiration' => substr((clone $lots)->min('date_peremption') ?? $produit->date_expiration, 0, 10),
        ]);
    }
}
