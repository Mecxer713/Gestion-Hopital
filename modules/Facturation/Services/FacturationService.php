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
use App\Support\Devise;
use App\Support\Numero;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Facturation\Models\ActeFacturable;
use Modules\Facturation\Models\Facture;
use Modules\Facturation\Models\FacturePayeur;
use Modules\Facturation\Models\Paiement;
use Modules\Facturation\Models\ReleveEntreprise;
use Modules\Facturation\Models\SessionCaisse;
use Modules\Facturation\Models\Tarif;
use Modules\Patients\Models\Patient;

class FacturationService
{
    public function __construct(
        private DeclarationFiscaleService $fiscal,
        private PayeurService $payeurs,
        private ChangeService $change,
        private CaisseService $caisse,
    ) {}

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
            $sansPaiement = (float) $facture->montant_paye === 0.0 && ! $facture->kongo_code_dgi && ! $facture->estRelevee() && $facture->type_piece === Facture::FACTURE;
            if (! $sansPaiement || in_array($facture->statut, [Facture::ANNULEE, Facture::CREDITEE], true)) {
                throw ValidationException::withMessages(['facture' => 'Une facture encaissée, déclarée ou relevée ne peut pas être annulée. Faites un avoir.']);
            }

            if ($refus = $facture->verrou()) {
                throw ValidationException::withMessages(['facture' => $refus]);
            }

            $facture->update(['statut' => Facture::ANNULEE]);
            $this->rendreLesActes($facture);
        });
    }

    /** Le payeur refuse sa part : elle quitte son relevé et le patient la doit. */
    public function reprendrePart(FacturePayeur $part): Facture
    {
        return DB::transaction(function () use ($part) {
            $facture = $this->verrouiller($part->facture);
            $releve = $part->releve_entreprise_id ? ReleveEntreprise::lockForUpdate()->find($part->releve_entreprise_id) : null;
            if ($facture->type_piece !== Facture::FACTURE || in_array($facture->statut, [Facture::ANNULEE, Facture::CREDITEE], true) || ($releve && $releve->statut !== 'Émis')) {
                throw ValidationException::withMessages(['facture' => 'Cette facture est annulée ou créditée, ou son relevé est déjà réglé.']);
            }
            $releve?->update(['montant' => round((float) $releve->montant - $part->montant, 2)]);
            $facture->part_entreprise = round((float) $facture->part_entreprise - $part->montant, 2);
            $part->delete();
            $this->recalculer($facture);

            return $facture;
        });
    }

    /** Les actes d'une facture annulée reviennent sur le compte du patient, pour une nouvelle facture. */
    private function rendreLesActes(Facture $facture): void
    {
        ActeFacturable::where(['facture_id' => $facture->id, 'statut' => ActeFacturable::FACTURE])->get()
            ->each->update(['facture_id' => null, 'statut' => ActeFacturable::A_FACTURER]);
    }

    /** Remise en pourcentage sur toute la facture. Elle baisse chaque ligne, donc aussi la taxe et la part des payeurs. */
    public function remettre(Facture $facture, float $taux, ?string $motif, User $user): Facture
    {
        return DB::transaction(function () use ($facture, $taux, $motif, $user) {
            $facture = $this->verrouiller($facture);
            $this->exigerModifiable($facture);

            $lignes = $facture->lignes()->with('tarif')->get()->each(function ($l) use ($taux) {
                $l->prix_brut ??= $l->prix_unitaire;
                $l->prix_unitaire = $this->net((float) $l->prix_brut, $taux);
                $l->total = round((float) $l->quantite * (float) $l->prix_unitaire, 2);
                $l->save();
            });
            $total = round($lignes->sum(fn ($l) => (float) $l->total), 2);
            if ($total <= 0) {
                throw ValidationException::withMessages(['taux' => 'Le reste à facturer doit être supérieur à zéro.']);
            }
            $avecCouvertures = $facture->payeurs()->whereNotNull('taux')->exists();
            $parts = $this->payeurs->repartir($lignes->map(fn ($l) => ['total' => (float) $l->total, 'programme_id' => $l->tarif?->programme_id])->all(),
                $avecCouvertures ? $this->payeurs->pour($facture->patient) : []);
            $facture->payeurs()->delete();
            $facture->payeurs()->createMany($parts);
            $facture->fill([
                'montant_total' => $total, 'part_entreprise' => round(array_sum(array_column($parts, 'montant')), 2),
                'remise_taux' => $taux, 'remise_motif' => $taux > 0 ? $motif : null, 'remise_par_id' => $taux > 0 ? $user->id : null,
            ]);
            $this->recalculer($facture);

            return $facture;
        });
    }

    private function net(float $prix, float $taux): float
    {
        return round($prix * (100 - $taux) / 100, 2);
    }

    private function remplir(Facture $facture, array $data, array $lignes, bool $convention): Facture
    {
        $lignes = $this->chiffrer($lignes, $data['devise'], $facture->proprietaite_id, (float) $facture->remise_taux);
        $total = round(array_sum(array_column($lignes, 'total')), 2);
        if ($total <= 0) {
            throw ValidationException::withMessages(['lignes' => 'Le total de la facture doit être supérieur à zéro.']);
        }

        $patient = empty($data['patient_id']) ? null
            : Patient::where('proprietaite_id', $facture->proprietaite_id)->findOrFail($data['patient_id']);
        $parts = $this->payeurs->repartir($lignes, $convention && $patient ? $this->payeurs->pour($patient) : []);

        $facture->fill([
            'date_facture' => $data['date_facture'],
            'patient_id' => $patient?->id,
            'nom_patient' => $patient?->nom_pat ?? $data['nom_patient'],
            'motif' => Str::limit(implode(', ', array_unique(array_column($lignes, 'libelle'))), 250),
            'devise' => $data['devise'],
            'montant_total' => $total,
            'part_entreprise' => round(array_sum(array_column($parts, 'montant')), 2),
        ]);
        if (! empty($data['hebergement_id'])) {
            $facture->hebergement_id = $data['hebergement_id'];
        }
        $facture->save();

        $facture->lignes()->delete();
        $facture->lignes()->createMany(array_map(fn (array $l) => Arr::except($l, 'programme_id'), $lignes));
        $facture->payeurs()->delete();
        $facture->payeurs()->createMany($parts);
        $this->recalculer($facture);

        return $facture;
    }

    /** Le prix d'un tarif vient toujours de la grille, jamais du formulaire. */
    private function chiffrer(array $lignes, string $devise, int $hopital, float $remise): array
    {
        $tarifs = Tarif::where('proprietaite_id', $hopital)
            ->whereIn('id', array_filter(array_column($lignes, 'tarif_id')))->get()->keyBy('id');

        $hopitalFiscal = Proprietaite::find($hopital);
        $groupes = $this->fiscal->groupes($hopitalFiscal);
        $defaut = $this->fiscal->groupeParDefaut($hopitalFiscal);

        return array_map(function (array $ligne) use ($tarifs, $devise, $groupes, $defaut, $remise) {
            if (! empty($ligne['tarif_id'])) {
                $tarif = $tarifs->get($ligne['tarif_id']);
                if (! $tarif || ! $tarif->actif || $tarif->devise !== $devise) {
                    throw ValidationException::withMessages(['lignes' => 'Un des tarifs choisis n\'est plus disponible dans cette devise.']);
                }
                $ligne = [...$ligne, 'libelle' => $tarif->libelle, 'categorie' => $tarif->categorie, 'prix_unitaire' => $tarif->prix, 'groupe_taxe' => $tarif->groupe_taxe, 'programme_id' => $tarif->programme_id];
            }

            $net = $this->net((float) $ligne['prix_unitaire'], $remise);
            $groupe = isset($groupes[$ligne['groupe_taxe'] ?? '']) ? $ligne['groupe_taxe'] : $defaut;

            return [
                'tarif_id' => $ligne['tarif_id'] ?? null,
                'produit_id' => $ligne['produit_id'] ?? null,
                'categorie' => $ligne['categorie'] ?? 'Autre',
                'libelle' => $ligne['libelle'],
                'quantite' => $ligne['quantite'],
                'prix_unitaire' => $net,
                'prix_brut' => $remise > 0 ? $ligne['prix_unitaire'] : null,
                'total' => round((float) $ligne['quantite'] * $net, 2),
                'groupe_taxe' => $groupe,
                'taux_taxe' => $groupes[$groupe],
                'programme_id' => $ligne['programme_id'] ?? null,
            ];
        }, array_values($lignes));
    }

    // ─── Paiements ───────────────────────────────────────────────────────────────

    /** Encaissement au guichet, partiel ou total, dans la devise de la facture ou une autre. */
    public function encaisser(Facture $facture, float $recu, string $mode, User $user, ?string $reference = null, ?string $deviseRecue = null): Paiement
    {
        return $this->enregistrer($facture, function (Facture $facture) use ($recu, $mode, $user, $reference, $deviseRecue) {
            if (! $facture->estPayable()) {
                throw ValidationException::withMessages(['montant' => 'Cette facture n\'attend plus de paiement.']);
            }

            $devise = $this->devise($facture);
            $deviseRecue ??= $devise;
            $taux = $this->change->exiger($facture->proprietaite_id, $devise, $deviseRecue);
            $du = $this->change->equivalent($facture->solde, $taux, $deviseRecue);
            if ($recu <= 0 || $recu > $du + 0.001) {
                throw ValidationException::withMessages(['montant' => "Le montant doit être compris entre 0.01 et {$du} {$deviseRecue}."]);
            }
            // Le solde exact, ou l'équivalent d'un acompte.
            $montant = abs($recu - $du) < 0.001 ? $facture->solde : min($facture->solde, round($recu / $taux, 2));
            if ($montant <= 0) {
                throw ValidationException::withMessages(['montant' => 'Ce montant est trop petit une fois converti.']);
            }

            return [
                'montant' => $montant, 'mode' => $mode, 'reference' => $reference,
                'session_caisse_id' => $mode === Paiement::ESPECES ? $this->caisse->exiger($user, $facture->proprietaite_id)->id : null,
                'montant_recu' => $recu, 'devise_recue' => $deviseRecue, 'taux_change' => $deviseRecue === $devise ? null : $taux,
            ];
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
            $devise = $this->devise($verrouillee);
            $paiement = Paiement::create([
                'montant_recu' => $donnees['montant'],
                'devise_recue' => $devise,
                ...$donnees,
                'proprietaite_id' => $verrouillee->proprietaite_id,
                'facture_id' => $verrouillee->id,
                'devise' => $devise,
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
                $facture->type_piece === Facture::AVOIR || $facture->statut === Facture::CREDITEE => 'Cette facture a fait l\'objet d\'un avoir.',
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

    // ─── Avoirs ──────────────────────────────────────────────────────────────────

    /**
     * Annule comptablement une facture déjà payée, déclarée ou relevée. L'avoir reprend tout
     * en négatif ; une correction se fait en établissant ensuite une nouvelle facture.
     */
    public function crediter(Facture $facture, string $motif): Facture
    {
        return DB::transaction(function () use ($facture, $motif) {
            $facture = $this->verrouiller($facture);
            if ($facture->type_piece === Facture::AVOIR || in_array($facture->statut, [Facture::ANNULEE, Facture::CREDITEE, Facture::EN_ATTENTE], true)) {
                throw ValidationException::withMessages(['facture' => 'Un avoir concerne une facture payée, même en partie. Sinon, annulez simplement la facture.']);
            }

            $avoir = Facture::create([
                ...$facture->only(['proprietaite_id', 'patient_id', 'nom_patient', 'devise', 'hebergement_id', 'remise_taux', 'remise_motif']),
                'type_piece' => Facture::AVOIR,
                'avoir_de_id' => $facture->id,
                'num_facture' => Numero::suivant($facture->proprietaite_id, 'avoir', 'AV', 'factures', 'num_facture'),
                'date_facture' => today()->toDateString(),
                'motif' => Str::limit("Avoir sur {$facture->num_facture}", 250),
                'motif_avoir' => $motif,
                'montant_total' => -(float) $facture->montant_total,
                'part_entreprise' => -(float) $facture->part_entreprise,
                'montant_paye' => 0,
                'statut' => (float) $facture->montant_paye > 0 ? Facture::A_REMBOURSER : Facture::REMBOURSEE,
            ]);
            $avoir->lignes()->createMany($facture->lignes->map(fn ($l) => [
                ...$l->only(['tarif_id', 'produit_id', 'categorie', 'libelle', 'prix_unitaire', 'prix_brut', 'groupe_taxe', 'taux_taxe']),
                'quantite' => -(float) $l->quantite, 'total' => -(float) $l->total,
            ])->all());
            $avoir->payeurs()->createMany($facture->payeurs->map(fn ($p) => [
                ...$p->only(['entreprise_id', 'num_affilie', 'taux']), 'montant' => -$p->montant,
            ])->all());
            $facture->update(['statut' => Facture::CREDITEE]);
            $this->rendreLesActes($facture);

            if ($facture->kongo_code_dgi) {
                DB::afterCommit(fn () => $this->fiscal->declarer($avoir));
            }

            return $avoir;
        });
    }

    /** Rend au patient ce qu'il avait payé. Les espèces sortent de la caisse ouverte de l'agent. */
    public function rembourser(Facture $avoir, string $mode, User $user, ?string $reference = null): Paiement
    {
        return DB::transaction(function () use ($avoir, $mode, $user, $reference) {
            $avoir = $this->verrouiller($avoir);
            if ($avoir->statut !== Facture::A_REMBOURSER) {
                throw ValidationException::withMessages(['facture' => 'Il n\'y a rien à rembourser sur cette pièce.']);
            }
            $montant = (float) $avoir->origine->montant_paye;
            $devise = $this->devise($avoir);

            $session = $mode === Paiement::ESPECES ? $this->caisse->exiger($user, $avoir->proprietaite_id) : null;
            if ($session && ($this->caisse->attendu($session)[$devise] ?? 0) < $montant) {
                throw ValidationException::withMessages(['caisse' => "Votre caisse ne contient pas {$montant} {$devise}."]);
            }

            $avoir->update(['statut' => Facture::REMBOURSEE, 'montant_paye' => -$montant]);

            return Paiement::create([
                'proprietaite_id' => $avoir->proprietaite_id, 'facture_id' => $avoir->id, 'session_caisse_id' => $session?->id,
                'user_id' => $user->id, 'num_recu' => Numero::suivant($avoir->proprietaite_id, 'recu', 'REC', 'paiements', 'num_recu'),
                'montant' => -$montant, 'devise' => $devise, 'montant_recu' => -$montant, 'devise_recue' => $devise,
                'mode' => $mode, 'reference' => $reference, 'recu_le' => now(),
            ]);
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
        $facture->refresh()->load('lignes', 'payeurs.entreprise', 'patient', 'origine');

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
        return $facture->devise ?: Devise::parDefaut($facture->proprietaite);
    }
}
