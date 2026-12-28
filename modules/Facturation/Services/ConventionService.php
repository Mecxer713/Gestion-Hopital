<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Services;

use App\Models\User;
use App\Modules\Extensions;
use App\Support\Numero;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Facturation\Models\Facture;
use Modules\Facturation\Models\FacturePayeur;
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
            // Les avoirs viennent en déduction. Un solde nul ou négatif attend le relevé suivant.
            $lots = $this->aRelever($entreprise)
                ->whereHas('facture', fn ($q) => $q->where('date_facture', '<=', $mois->copy()->endOfMonth()->toDateString()))
                ->lockForUpdate()->get()->groupBy('facture.devise')
                ->filter(fn (Collection $lot) => round($lot->sum('montant'), 2) > 0);

            if ($lots->isEmpty()) {
                throw ValidationException::withMessages(['mois' => 'Aucun montant à relever pour ce payeur.']);
            }

            return $lots->map(function (Collection $lot, string $devise) use ($entreprise, $mois) {
                $releve = ReleveEntreprise::create([
                    'proprietaite_id' => $entreprise->proprietaite_id,
                    'entreprise_id' => $entreprise->id,
                    'num_releve' => Numero::suivant($entreprise->proprietaite_id, 'releve', 'REL'),
                    'periode' => $mois->copy()->startOfMonth()->toDateString(),
                    'devise' => $devise,
                    'montant' => round($lot->sum('montant'), 2),
                    'statut' => 'Émis',
                ]);
                FacturePayeur::whereIn('id', $lot->pluck('id'))->update(['releve_entreprise_id' => $releve->id]);

                return $releve;
            })->values();
        });
    }

    /** Parts de factures que ce payeur n'a pas encore reçues sur un relevé. */
    public function aRelever(Entreprise $entreprise): Builder
    {
        return FacturePayeur::with('facture')->where('entreprise_id', $entreprise->id)->whereNull('releve_entreprise_id')
            ->whereHas('facture', fn ($q) => $q->where('statut', '!=', Facture::ANNULEE));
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
                'montant_recu' => $releve->montant,
                'devise_recue' => $releve->devise,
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
            if ($refus = array_values(Extensions::appeler('releve.verrou', $releve))[0] ?? null) {
                throw ValidationException::withMessages(['releve' => $refus]);
            }
            FacturePayeur::where('releve_entreprise_id', $releve->id)->update(['releve_entreprise_id' => null]);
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
