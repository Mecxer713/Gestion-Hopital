<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Pharmacie\Services;

use App\Models\User;
use App\Support\Devise;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Facturation\Models\Facture;
use Modules\Facturation\Services\CompteService;
use Modules\Facturation\Services\FacturationService;
use Modules\Pharmacie\Models\Delivrance;
use Modules\Soins\Models\Ordonnance;
use Modules\Soins\Models\OrdonnanceLigne;
use Modules\Soins\Services\AllergieService;
use Modules\Stock\Models\Produit;
use Modules\Stock\Services\StockService;

class DelivranceService
{
    public function __construct(
        private AllergieService $allergies,
        private StockService $stock,
        private FacturationService $facturation,
        private CompteService $comptes,
    ) {}

    /**
     * Sort les médicaments du stock et prépare la facture à encaisser.
     *
     * @param  array<int, array{id: int, produit_id: int, quantite: int}>  $demandes
     */
    public function delivrer(Ordonnance $ordonnance, array $demandes, bool $allergieConfirmee, User $user): Delivrance
    {
        return DB::transaction(function () use ($ordonnance, $demandes, $allergieConfirmee, $user) {
            $ordonnance = Ordonnance::lockForUpdate()->findOrFail($ordonnance->id);
            if (! $ordonnance->estValide()) {
                throw ValidationException::withMessages(['lignes' => 'Le médecin n\'a pas encore validé cette ordonnance.']);
            }
            // Séparation des pouvoirs : celui qui prescrit ne sort pas les médicaments.
            if (in_array($user->id, [$ordonnance->prescripteur_id, $ordonnance->valide_par_id], true)) {
                throw ValidationException::withMessages(['lignes' => 'Le prescripteur ne peut pas délivrer sa propre ordonnance.']);
            }
            $lignes = $ordonnance->lignes()->get()->keyBy('id');
            $produits = Produit::whereIn('id', array_column($demandes, 'produit_id'))->get()->keyBy('id');

            $this->allergies->verifier($ordonnance->patient, $produits->pluck('designation_prod')->all(), $allergieConfirmee);

            $delivrance = Delivrance::create([
                'proprietaite_id' => $ordonnance->proprietaite_id,
                'ordonnance_id' => $ordonnance->id,
                'user_id' => $user->id,
            ]);

            $facturees = [];
            foreach ($demandes as $demande) {
                /** @var OrdonnanceLigne|null $ligne */
                $ligne = $lignes->get($demande['id']);
                $produit = $produits->get($demande['produit_id']);
                $quantite = (int) $demande['quantite'];
                if (! $ligne || ! $produit || $quantite > $ligne->quantite - $ligne->quantite_delivree) {
                    throw ValidationException::withMessages(['lignes' => 'La quantité demandée dépasse ce qui reste à délivrer.']);
                }

                $this->stock->delivrer($produit, $quantite, $delivrance->id, $ligne->id);
                $ligne->increment('quantite_delivree', $quantite);
                $facturees[] = [
                    'produit_id' => $produit->id, 'categorie' => 'Pharmacie', 'libelle' => $produit->designation_prod,
                    'quantite' => $quantite, 'prix_unitaire' => (float) $produit->prix_unitaire,
                ];
            }

            $devise = Devise::parDefaut($ordonnance->proprietaite);
            // Pendant un séjour, les médicaments vont sur le compte et se règlent à la sortie.
            if ($this->comptes->regleALaSortie($ordonnance->patient_id)) {
                foreach ($facturees as $i => $l) {
                    $this->comptes->ajouter($delivrance, $ordonnance->patient_id, [], $l['libelle'], 'Pharmacie', $l['quantite'], ['prix' => $l['prix_unitaire'], 'devise' => $devise, 'cle' => "ligne-{$i}"]);
                }

                return $delivrance;
            }

            if (collect($facturees)->sum(fn ($l) => $l['quantite'] * $l['prix_unitaire']) > 0) {
                $facture = $this->facturation->creer([
                    'date_facture' => now()->toDateString(),
                    'devise' => $devise,
                    'patient_id' => $ordonnance->patient_id,
                    'nom_patient' => $ordonnance->nom_malade,
                ], $facturees, $ordonnance->proprietaite_id);
                $delivrance->update(['facture_id' => $facture->id]);
            }

            return $delivrance;
        });
    }

    /** Remet les médicaments dans leurs lots et annule la facture, si rien n'est payé. */
    public function annuler(Delivrance $delivrance): void
    {
        DB::transaction(function () use ($delivrance) {
            $delivrance = Delivrance::lockForUpdate()->findOrFail($delivrance->id);
            if ($delivrance->annulee_le) {
                throw ValidationException::withMessages(['delivrance' => 'Cette délivrance est déjà annulée.']);
            }

            $delivrance->update(['annulee_le' => now()]);
            $this->comptes->annuler($delivrance);
            // Une facture déjà payée se corrige par un avoir ; il ne reste alors que le stock à reprendre.
            if ($delivrance->facture && $delivrance->facture->statut !== Facture::CREDITEE) {
                $this->facturation->annuler($delivrance->facture);
            }

            foreach ($delivrance->mouvements()->where('type', 'Délivrance')->with('lot')->get() as $sortie) {
                $this->stock->mouvoir($sortie->lot, -$sortie->quantite, 'Retour', [
                    'delivrance_id' => $delivrance->id, 'ordonnance_ligne_id' => $sortie->ordonnance_ligne_id,
                ]);
                OrdonnanceLigne::whereKey($sortie->ordonnance_ligne_id)->decrement('quantite_delivree', -$sortie->quantite);
            }
        });
    }
}
