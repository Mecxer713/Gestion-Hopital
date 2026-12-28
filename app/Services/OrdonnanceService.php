<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Services;

use App\Models\Delivrance;
use App\Models\Ordonnance;
use App\Models\OrdonnanceLigne;
use App\Models\Patient;
use App\Models\Produit;
use App\Models\User;
use App\Support\Numero;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrdonnanceService
{
    public function __construct(
        private AllergieService $allergies,
        private StockService $stock,
        private FacturationService $facturation,
    ) {}

    public function creer(array $data, array $lignes, bool $allergieConfirmee, int $hopital): Ordonnance
    {
        return DB::transaction(fn () => $this->remplir(new Ordonnance([
            'proprietaite_id' => $hopital,
            'num_ordonnance' => Numero::suivant($hopital, 'ordonnance', 'ORD', 'ordonnances', 'num_ordonnance'),
        ]), $data, $lignes, $allergieConfirmee));
    }

    public function modifier(Ordonnance $ordonnance, array $data, array $lignes, bool $allergieConfirmee): Ordonnance
    {
        return DB::transaction(function () use ($ordonnance, $data, $lignes, $allergieConfirmee) {
            $ordonnance = Ordonnance::lockForUpdate()->findOrFail($ordonnance->id);
            $this->exigerModifiable($ordonnance);

            return $this->remplir($ordonnance, $data, $lignes, $allergieConfirmee);
        });
    }

    public function exigerModifiable(Ordonnance $ordonnance): void
    {
        if ($ordonnance->estVerrouillee()) {
            throw ValidationException::withMessages(['ordonnance' => 'Des médicaments de cette ordonnance sont déjà délivrés. Faites une nouvelle ordonnance.']);
        }
    }

    private function remplir(Ordonnance $ordonnance, array $data, array $lignes, bool $allergieConfirmee): Ordonnance
    {
        $patient = Patient::findOrFail($data['patient_id']);
        $produits = Produit::whereIn('id', array_filter(array_column($lignes, 'produit_id')))->get()->keyBy('id');

        $lignes = array_map(fn (array $l) => [
            'produit_id' => $l['produit_id'] ?? null,
            'medicament' => $produits->get($l['produit_id'] ?? 0)?->designation_prod ?? $l['medicament'],
            ...collect($l)->only(['dose', 'frequence', 'duree', 'quantite', 'instructions'])->all(),
        ], array_values($lignes));

        $alerte = $this->verifierAllergies($patient, array_column($lignes, 'medicament'), $allergieConfirmee);

        $ordonnance->fill([
            'patient_id' => $patient->id,
            'nom_malade' => $patient->nom_pat,
            'age' => (int) $patient->age_pat,
            'sexe' => $patient->sexe ?? 'Non précisé',
            'poids' => $data['poids'] ?? null,
            'datedes' => $data['datedes'],
            'nom_medecin' => $data['nom_medecin'],
            'medicaments' => $this->texte($lignes),
            'prix_tot' => number_format(collect($lignes)->sum(fn ($l) => $l['quantite'] * (float) $produits->get($l['produit_id'])?->prix_unitaire), 2, '.', ''),
            'alerte_allergie' => $alerte,
        ])->save();

        $ordonnance->lignes()->delete();
        $ordonnance->lignes()->createMany($lignes);

        return $ordonnance;
    }

    /** Bloque tant que le soignant n'a pas confirmé ; garde ensuite la trace de l'alerte. */
    private function verifierAllergies(?Patient $patient, array $medicaments, bool $confirmee): ?string
    {
        $conflits = $this->allergies->conflits($patient, $medicaments);
        if ($conflits && ! $confirmee) {
            throw ValidationException::withMessages(['allergie' => 'Allergie possible : ' . implode(', ', $conflits) . '.']);
        }

        return $conflits ? mb_substr(implode(', ', $conflits), 0, 500) : null;
    }

    /** Texte repris sur l'ordonnance imprimée et dans les listes. */
    private function texte(array $lignes): string
    {
        return collect($lignes)->map(function (array $l, int $i) {
            $posologie = implode(', ', array_filter([$l['dose'] ?? null, $l['frequence'] ?? null, isset($l['duree']) ? "pendant {$l['duree']}" : null]));

            return ($i + 1) . '. ' . $l['medicament']
                . ($posologie ? " : {$posologie}" : '')
                . " (quantité : {$l['quantite']})"
                . (empty($l['instructions']) ? '' : "\n    {$l['instructions']}");
        })->implode("\n");
    }

    // ─── Délivrance ──────────────────────────────────────────────────────────────

    /**
     * Sort les médicaments du stock et prépare la facture à encaisser.
     *
     * @param  array<int, array{id: int, produit_id: int, quantite: int}>  $demandes
     */
    public function delivrer(Ordonnance $ordonnance, array $demandes, bool $allergieConfirmee, User $user): Delivrance
    {
        return DB::transaction(function () use ($ordonnance, $demandes, $allergieConfirmee, $user) {
            $ordonnance = Ordonnance::lockForUpdate()->findOrFail($ordonnance->id);
            $lignes = $ordonnance->lignes()->get()->keyBy('id');
            $produits = Produit::whereIn('id', array_column($demandes, 'produit_id'))->get()->keyBy('id');

            $this->verifierAllergies($ordonnance->patient, $produits->pluck('designation_prod')->all(), $allergieConfirmee);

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

            if (collect($facturees)->sum(fn ($l) => $l['quantite'] * $l['prix_unitaire']) > 0) {
                $facture = $this->facturation->creer([
                    'date_facture' => now()->toDateString(),
                    'devise' => $this->facturation->deviseParDefaut($ordonnance->proprietaite),
                    'patient_id' => $ordonnance->patient_id,
                    'nom_patient' => $ordonnance->nom_malade,
                ], $facturees, $ordonnance->proprietaite_id);
                $delivrance->update(['facture_id' => $facture->id]);
            }

            return $delivrance;
        });
    }

    /** Remet les médicaments dans leurs lots et annule la facture, si rien n'est payé. */
    public function annulerDelivrance(Delivrance $delivrance): void
    {
        DB::transaction(function () use ($delivrance) {
            $delivrance = Delivrance::lockForUpdate()->findOrFail($delivrance->id);
            if ($delivrance->annulee_le) {
                throw ValidationException::withMessages(['delivrance' => 'Cette délivrance est déjà annulée.']);
            }

            $delivrance->update(['annulee_le' => now()]);
            if ($delivrance->facture) {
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
