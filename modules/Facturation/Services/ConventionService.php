<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Services;

use App\Models\User;
use App\Support\Numero;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Facturation\Models\Facture;
use Modules\Facturation\Models\Paiement;
use Modules\Facturation\Models\ReleveEntreprise;
use Modules\Patients\Models\Entreprise;

class ConventionService
{
    /**
     * Un relevé par devise. Il reprend aussi les factures oubliées des mois
     * précédents, pour qu'aucune part d'entreprise ne se perde.
     *
     * @return Collection<int, ReleveEntreprise>
     */
    public function generer(Entreprise $entreprise, Carbon $mois): Collection
    {
        return DB::transaction(function () use ($entreprise, $mois) {
            $factures = Facture::where('entreprise_id', $entreprise->id)
                ->where('part_entreprise', '>', 0)
                ->whereNull('releve_entreprise_id')
                ->where('statut', '!=', Facture::ANNULEE)
                ->where('date_facture', '<=', $mois->copy()->endOfMonth()->toDateString())
                ->lockForUpdate()->get();

            if ($factures->isEmpty()) {
                throw ValidationException::withMessages(['mois' => 'Aucune facture à relever pour cette entreprise.']);
            }

            return $factures->groupBy('devise')->map(function (Collection $lot, string $devise) use ($entreprise, $mois) {
                $releve = ReleveEntreprise::create([
                    'proprietaite_id' => $entreprise->proprietaite_id,
                    'entreprise_id' => $entreprise->id,
                    'num_releve' => Numero::suivant($entreprise->proprietaite_id, 'releve', 'REL'),
                    'periode' => $mois->copy()->startOfMonth()->toDateString(),
                    'devise' => $devise,
                    'montant' => round($lot->sum(fn (Facture $f) => (float) $f->part_entreprise), 2),
                    'statut' => 'Émis',
                ]);
                Facture::whereIn('id', $lot->pluck('id'))->update(['releve_entreprise_id' => $releve->id]);

                return $releve;
            })->values();
        });
    }

    public function regler(ReleveEntreprise $releve, string $date, ?string $reference, User $user): void
    {
        DB::transaction(function () use ($releve, $date, $reference, $user) {
            $releve = $this->verrouillerEmis($releve);
            $releve->update(['statut' => 'Payé', 'regle_le' => $date]);

            Paiement::create([
                'proprietaite_id' => $releve->proprietaite_id,
                'releve_entreprise_id' => $releve->id,
                'user_id' => $user->id,
                'num_recu' => Numero::suivant($releve->proprietaite_id, 'recu', 'REC', 'paiements', 'num_recu'),
                'montant' => $releve->montant,
                'devise' => $releve->devise,
                'mode' => Paiement::VIREMENT,
                'reference' => $reference ? "{$releve->num_releve}:{$releve->proprietaite_id}:{$reference}" : null,
                'recu_le' => $date,
            ]);
        });
    }

    /** Supprime un relevé non réglé ; ses factures redeviennent à relever. */
    public function supprimer(ReleveEntreprise $releve): void
    {
        DB::transaction(function () use ($releve) {
            $releve = $this->verrouillerEmis($releve);
            Facture::where('releve_entreprise_id', $releve->id)->update(['releve_entreprise_id' => null]);
            $releve->delete();
        });
    }

    private function verrouillerEmis(ReleveEntreprise $releve): ReleveEntreprise
    {
        $releve = ReleveEntreprise::lockForUpdate()->findOrFail($releve->id);
        if ($releve->statut !== 'Émis') {
            throw ValidationException::withMessages(['releve' => 'Ce relevé est déjà réglé.']);
        }

        return $releve;
    }
}
