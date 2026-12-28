<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Services;

use App\Models\Proprietaite;
use App\Models\User;
use App\Support\Numero;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Facturation\Models\Facture;
use Modules\Facturation\Models\Paiement;
use Modules\Facturation\Models\SessionCaisse;
use Modules\Facturation\Models\Tarif;
use Modules\Patients\Models\Entreprise;
use Modules\Patients\Models\Patient;

class FacturationService
{
    public function __construct(private DeclarationFiscaleService $fiscal) {}

    // ─── Factures ────────────────────────────────────────────────────────────────

    /**
     * @param  array{date_facture: string, devise: string, patient_id?: ?int, nom_patient?: ?string, hebergement_id?: ?int}  $data
     * @param  array<int, array{tarif_id?: ?int, produit_id?: ?int, categorie?: ?string, libelle?: ?string, quantite: float|string, prix_unitaire?: float|string|null}>  $lignes
     */
    public function creer(array $data, array $lignes, int $hopital, bool $convention = true): Facture
    {
        return DB::transaction(function () use ($data, $lignes, $hopital, $convention) {
            $facture = new Facture([
                'proprietaite_id' => $hopital,
                'num_facture' => Numero::suivant($hopital, 'facture', 'FAC', 'factures', 'num_facture'),
                'statut' => Facture::EN_ATTENTE,
                'montant_paye' => 0,
            ]);

            return $this->remplir($facture, $data, $lignes, $convention);
        });
    }

    public function modifier(Facture $facture, array $data, array $lignes, bool $convention = true): Facture
    {
        return DB::transaction(function () use ($facture, $data, $lignes, $convention) {
            $facture = $this->verrouiller($facture);
            $this->exigerModifiable($facture);

            return $this->remplir($facture, $data, $lignes, $convention);
        });
    }

    public function annuler(Facture $facture): void
    {
        DB::transaction(function () use ($facture) {
            $facture = $this->verrouiller($facture);

            // Une facture entièrement prise en charge est soldée sans aucun paiement.
            $sansPaiement = (float) $facture->montant_paye === 0.0 && ! $facture->kongo_code_dgi && ! $facture->releve_entreprise_id;
            if (! $sansPaiement || $facture->statut === Facture::ANNULEE) {
                throw ValidationException::withMessages(['facture' => 'Une facture encaissée, déclarée ou relevée ne peut pas être annulée.']);
            }

            if ($refus = $facture->verrou()) {
                throw ValidationException::withMessages(['facture' => $refus]);
            }

            $facture->update(['statut' => Facture::ANNULEE]);
        });
    }

    private function remplir(Facture $facture, array $data, array $lignes, bool $convention): Facture
    {
        $lignes = $this->chiffrer($lignes, $data['devise'], $facture->proprietaite_id);
        $total = round(array_sum(array_column($lignes, 'total')), 2);
        if ($total <= 0) {
            throw ValidationException::withMessages(['lignes' => 'Le total de la facture doit être supérieur à zéro.']);
        }

        $patient = empty($data['patient_id']) ? null
            : Patient::where('proprietaite_id', $facture->proprietaite_id)->findOrFail($data['patient_id']);
        $entreprise = $convention && $patient?->entreprise_id
            ? Entreprise::where('actif', true)->where('taux_prise_en_charge', '>', 0)->find($patient->entreprise_id)
            : null;
        $taux = (float) ($entreprise?->taux_prise_en_charge ?? 0);

        $facture->fill([
            'date_facture' => $data['date_facture'],
            'patient_id' => $patient?->id,
            'nom_patient' => $patient?->nom_pat ?? $data['nom_patient'],
            'motif' => Str::limit(implode(', ', array_unique(array_column($lignes, 'libelle'))), 250),
            'devise' => $data['devise'],
            'montant_total' => $total,
            'entreprise_id' => $entreprise?->id,
            'taux_prise_en_charge' => $taux,
            'part_entreprise' => round($total * $taux / 100, 2),
        ]);
        if (! empty($data['hebergement_id'])) {
            $facture->hebergement_id = $data['hebergement_id'];
        }
        $facture->save();

        $facture->lignes()->delete();
        $facture->lignes()->createMany($lignes);
        $this->recalculer($facture);

        return $facture;
    }

    /** Le prix d'un tarif vient toujours de la grille, jamais du formulaire. */
    private function chiffrer(array $lignes, string $devise, int $hopital): array
    {
        $tarifs = Tarif::where('proprietaite_id', $hopital)
            ->whereIn('id', array_filter(array_column($lignes, 'tarif_id')))->get()->keyBy('id');

        return array_map(function (array $ligne) use ($tarifs, $devise) {
            if (! empty($ligne['tarif_id'])) {
                $tarif = $tarifs->get($ligne['tarif_id']);
                if (! $tarif || ! $tarif->actif || $tarif->devise !== $devise) {
                    throw ValidationException::withMessages(['lignes' => 'Un des tarifs choisis n\'est plus disponible dans cette devise.']);
                }
                $ligne = [...$ligne, 'libelle' => $tarif->libelle, 'categorie' => $tarif->categorie, 'prix_unitaire' => $tarif->prix];
            }

            return [
                'tarif_id' => $ligne['tarif_id'] ?? null,
                'produit_id' => $ligne['produit_id'] ?? null,
                'categorie' => $ligne['categorie'] ?? 'Autre',
                'libelle' => $ligne['libelle'],
                'quantite' => $ligne['quantite'],
                'prix_unitaire' => $ligne['prix_unitaire'],
                'total' => round((float) $ligne['quantite'] * (float) $ligne['prix_unitaire'], 2),
            ];
        }, array_values($lignes));
    }

    // ─── Paiements ───────────────────────────────────────────────────────────────

    /** Encaissement au guichet, partiel ou total. */
    public function encaisser(Facture $facture, float $montant, string $mode, User $user, ?string $reference = null): Paiement
    {
        return $this->enregistrer($facture, function (Facture $facture) use ($montant, $mode, $user, $reference) {
            if (! $facture->estPayable()) {
                throw ValidationException::withMessages(['montant' => 'Cette facture n\'attend plus de paiement.']);
            }
            if ($montant <= 0 || $montant > $facture->solde + 0.001) {
                throw ValidationException::withMessages(['montant' => "Le montant doit être compris entre 0.01 et {$facture->solde}."]);
            }

            $session = null;
            if ($mode === Paiement::ESPECES) {
                // Verrou : la caisse ne peut pas être clôturée pendant l'encaissement.
                $session = SessionCaisse::where('user_id', $user->id)
                    ->where('proprietaite_id', $facture->proprietaite_id)
                    ->whereNull('fermee_le')->lockForUpdate()->first();
                if (! $session) {
                    throw ValidationException::withMessages(['caisse' => 'Ouvrez votre caisse avant d\'encaisser des espèces.']);
                }
            }

            return ['montant' => $montant, 'mode' => $mode, 'session_caisse_id' => $session?->id, 'reference' => $reference];
        }, $user);
    }

    /**
     * Paiement en ligne confirmé par GoPay. L'argent est déjà reçu : il est toujours
     * enregistré, même si la facture a été réglée autrement entre-temps.
     */
    public function enregistrerGoPay(Facture $facture, float $montant, string $reference, ?User $user): ?Paiement
    {
        return $this->enregistrer($facture, fn () => Paiement::where('reference', $reference)->exists()
            ? null
            : ['montant' => $montant, 'mode' => Paiement::GOPAY, 'reference' => $reference], $user);
    }

    private function enregistrer(Facture $facture, callable $preparer, ?User $user): ?Paiement
    {
        [$paiement, $soldee] = DB::transaction(function () use ($facture, $preparer, $user) {
            $verrouillee = $this->verrouiller($facture);
            $donnees = $preparer($verrouillee);
            if ($donnees === null) {
                return [null, false];
            }

            $etaitPayable = $verrouillee->estPayable();
            $paiement = Paiement::create([
                ...$donnees,
                'proprietaite_id' => $verrouillee->proprietaite_id,
                'facture_id' => $verrouillee->id,
                'devise' => $this->devise($verrouillee),
                'num_recu' => Numero::suivant($verrouillee->proprietaite_id, 'recu', 'REC', 'paiements', 'num_recu'),
                'user_id' => $user?->id,
                'recu_le' => now(),
            ]);
            $this->recalculer($verrouillee, declarer: false);

            return [$paiement, $etaitPayable && $verrouillee->statut === Facture::PAYEE];
        });

        $facture->refresh();
        if ($soldee) {
            $this->fiscal->declarer($facture); // après la transaction : appel réseau
        }

        return $paiement;
    }

    public function annulerPaiement(Paiement $paiement, string $motif, User $user): void
    {
        DB::transaction(function () use ($paiement, $motif, $user) {
            $facture = $this->verrouiller($paiement->facture);
            $paiement = Paiement::lockForUpdate()->findOrFail($paiement->id);

            $refus = match (true) {
                $paiement->annule_le !== null => 'Ce paiement est déjà annulé.',
                (bool) $facture->kongo_code_dgi => 'Cette facture est déjà déclarée à KongoFiscal.',
                ! in_array($paiement->mode, [Paiement::ESPECES, Paiement::VIREMENT], true) => 'Un paiement en ligne se rembourse depuis GoPay.',
                $paiement->session_caisse_id && SessionCaisse::lockForUpdate()->find($paiement->session_caisse_id)?->fermee_le !== null => 'La caisse de ce paiement est déjà clôturée.',
                default => null,
            };
            if ($refus) {
                throw ValidationException::withMessages(['paiement' => $refus]);
            }

            $paiement->update(['annule_le' => now(), 'annule_par_id' => $user->id, 'motif_annulation' => $motif]);
            $this->recalculer($facture, declarer: false);
        });
    }

    /** Remet le montant payé et le statut en accord avec les paiements valides. */
    private function recalculer(Facture $facture, bool $declarer = true): void
    {
        $paye = round((float) $facture->paiements()->valides()->sum('montant'), 2);
        $facture->montant_paye = $paye;

        if ($facture->statut !== Facture::ANNULEE) {
            $facture->statut = match (true) {
                $facture->solde <= 0 => Facture::PAYEE,
                $paye > 0 => Facture::PARTIELLE,
                default => Facture::EN_ATTENTE,
            };
        }
        $facture->save();

        // Prise en charge à 100 % : la facture est soldée dès sa création.
        if ($declarer && $facture->statut === Facture::PAYEE) {
            DB::afterCommit(fn () => $this->fiscal->declarer($facture));
        }
    }

    private function verrouiller(Facture $facture): Facture
    {
        return Facture::lockForUpdate()->findOrFail($facture->id);
    }

    private function exigerModifiable(Facture $facture): void
    {
        if (! $facture->estModifiable()) {
            throw ValidationException::withMessages(['facture' => 'Cette facture a déjà un paiement et ne peut plus être modifiée.']);
        }
    }

    // ─── Affichage ───────────────────────────────────────────────────────────────

    /** Données du PDF ; compte aussi les impressions pour marquer les duplicatas. */
    public function preparePdfData(Facture $facture): array
    {
        $hopital = $facture->proprietaite;
        $facture->increment('print_count');
        $facture->refresh()->load('lignes', 'entreprise', 'patient');

        return [
            'facture'      => $facture,
            // Première impression = original, suivantes = DUPLICATA
            'is_duplicate' => $facture->print_count > 1,
            'print_count'  => $facture->print_count,
            'hopital'      => $hopital,
            'documents'    => $hopital?->document_settings ?? [],
            'devise'       => $this->devise($facture),
            ...$this->fiscal->taxes($facture),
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
}
