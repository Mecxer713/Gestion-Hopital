<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Services;

use App\Models\Proprietaite;
use App\Support\Devise;
use App\Support\Numero;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Facturation\Models\ActeFacturable;
use Modules\Facturation\Models\ComptePatient;
use Modules\Facturation\Models\Facture;
use Modules\Facturation\Models\Tarif;
use Modules\Patients\Models\Patient;

/** Compte du patient : des actes faits dans les services jusqu'à la facture. */
class CompteService
{
    public function __construct(private FacturationService $facturation) {}

    /** Ouvre le compte d'une visite ou d'un séjour, une seule fois par pièce. */
    public function ouvrir(Model $source, Patient $patient, string $type): ComptePatient
    {
        return ComptePatient::firstOrCreate(
            ['source_type' => $source->getMorphClass(), 'source_id' => $source->getKey()],
            [
                'proprietaite_id' => $patient->proprietaite_id, 'patient_id' => $patient->id, 'type' => $type, 'ouvert_le' => now(),
                'numero' => Numero::suivant($patient->proprietaite_id, 'compte', 'CPT', 'comptes_patient', 'numero'),
            ],
        );
    }

    public function fermer(Model $source): void
    {
        $this->de($source)?->update(['ferme_le' => now()]);
    }

    public function de(Model $source): ?ComptePatient
    {
        return ComptePatient::where(['source_type' => $source->getMorphClass(), 'source_id' => $source->getKey()])->first();
    }

    /** Compte où s'inscrit un acte fait maintenant : celui du séjour passe avant celui de la visite. */
    public function courant(int $patient): ?ComptePatient
    {
        return ComptePatient::ouverts()->where('patient_id', $patient)->orderByRaw("case when type = 'Séjour' then 0 else 1 end")->latest('id')->first();
    }

    /** Pendant un séjour, tout se règle à la sortie, sur une seule facture. */
    public function regleALaSortie(?int $patient): bool
    {
        return $patient && $this->courant($patient)?->type === ComptePatient::SEJOUR;
    }

    /**
     * Inscrit un acte. Le tarif est celui dont le déclencheur correspond, du plus précis au plus
     * général ; sans tarif, la ligne attend un prix au lieu d'être oubliée.
     *
     * @param  array<int, string>  $cles
     * @param  array{prix: float, devise: string, cle?: string}|null  $fixe  prix déjà connu, par exemple celui d'un médicament
     */
    public function ajouter(Model $source, int $patient, array $cles, string $libelle, string $categorie, float $quantite = 1, ?array $fixe = null): ActeFacturable
    {
        $patient = Patient::findOrFail($patient);
        $tarif = $fixe ? null : $this->tarif($cles, $patient->proprietaite_id);

        return ActeFacturable::firstOrCreate(
            ['source_type' => $source->getMorphClass(), 'source_id' => $source->getKey(), 'cle' => $fixe['cle'] ?? ''],
            [
                'proprietaite_id' => $patient->proprietaite_id, 'patient_id' => $patient->id, 'compte_id' => $this->courant($patient->id)?->id,
                'tarif_id' => $tarif?->id, 'user_id' => auth()->id(), 'categorie' => $tarif?->categorie ?? $categorie, 'libelle' => mb_substr($libelle, 0, 255), 'quantite' => $quantite,
                'prix' => $fixe['prix'] ?? $tarif?->prix, 'devise' => $fixe['devise'] ?? $tarif?->devise, 'statut' => ActeFacturable::A_FACTURER, 'realise_le' => now(),
            ],
        );
    }

    /** L'acte n'a finalement pas eu lieu. Déjà facturé, il se corrige sur la facture. */
    public function annuler(Model $source): void
    {
        ActeFacturable::aFacturer()->where(['source_type' => $source->getMorphClass(), 'source_id' => $source->getKey()])->get()
            ->each->update(['statut' => ActeFacturable::ANNULE, 'motif' => 'Acte annulé dans le service']);
    }

    /**
     * Prépare une facture par devise avec les actes choisis.
     *
     * @return Collection<int, Facture>
     */
    public function facturer(Patient $patient, array $actes): Collection
    {
        return DB::transaction(function () use ($patient, $actes) {
            $actes = ActeFacturable::aFacturer()->with('tarif')->where('patient_id', $patient->id)->whereIn('id', $actes)->lockForUpdate()->orderBy('id')->get();
            if ($actes->isEmpty() || $actes->contains(fn ($a) => $a->prix === null)) {
                throw ValidationException::withMessages(['actes' => $actes->isEmpty() ? 'Choisissez au moins un acte à facturer.' : 'Un des actes n\'a pas de prix. Saisissez-le d\'abord.']);
            }

            return $actes->groupBy('devise')->map(function (Collection $lot, string $devise) use ($patient) {
                $facture = $this->facturation->creer(['date_facture' => now()->toDateString(), 'devise' => $devise, 'patient_id' => $patient->id],
                    $lot->map->ligne()->all(), $patient->proprietaite_id);
                $this->rattacher($lot, $facture);

                return $facture;
            })->values();
        });
    }

    /** Actes d'un séjour qui peuvent aller sur sa facture. Les autres restent visibles sur le compte. */
    public function enAttente(Model $source, string $devise): Collection
    {
        $compte = $this->de($source);

        return $compte ? $compte->actes()->aFacturer()->with('tarif')->where('devise', $devise)->whereNotNull('prix')->lockForUpdate()->get() : collect();
    }

    public function rattacher(Collection $actes, Facture $facture): void
    {
        $actes->each->update(['statut' => ActeFacturable::FACTURE, 'facture_id' => $facture->id]);
    }

    private function tarif(array $cles, int $hopital): ?Tarif
    {
        $devise = Devise::parDefaut(Proprietaite::find($hopital));
        $tarifs = Tarif::where(['proprietaite_id' => $hopital, 'actif' => true])->whereIn('declencheur', $cles)->orderBy('id')->get();
        foreach ($cles as $cle) {
            $trouves = $tarifs->where('declencheur', $cle);
            if ($trouves->isNotEmpty()) {
                return $trouves->firstWhere('devise', $devise) ?? $trouves->first();
            }
        }

        return null;
    }
}
