<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Rapports\Services;

use App\Models\User;
use App\Modules\Extensions;
use Illuminate\Support\Carbon;
use Modules\Facturation\Models\Facture;
use Modules\Facturation\Models\FactureLigne;
use Modules\Facturation\Models\Paiement;
use Modules\Facturation\Models\ReleveEntreprise;

class RapportService
{
    /** Le rapport, sans les parties que cette personne n'a pas le droit de voir. */
    public function pour(User $user, Carbon $debut): array
    {
        $parties = ['RAPPORTS:ACTIVITY' => ['activite'], 'RAPPORTS:OCCUPANCY' => ['occupation'], 'RAPPORTS:REVENUE' => ['facture_par_service', 'encaisse_par_mode', 'impayes']];
        $interdites = collect($parties)->reject(fn ($cles, string $droit) => $user->can($droit))->flatten();

        return [...$this->mois($debut), ...$interdites->mapWithKeys(fn (string $cle) => [$cle => null])->all()];
    }

    /** Chiffres du mois ; les impayés sont ceux d'aujourd'hui. Une devise n'est jamais convertie. */
    public function mois(Carbon $debut): array
    {
        $fin = $debut->copy()->endOfMonth();
        $jours = [$debut->toDateString(), $fin->toDateString()];
        $heures = [$debut->copy()->startOfDay(), $fin];

        return [
            'facture_par_service' => FactureLigne::query()
                ->joinSub(Facture::where('statut', '!=', Facture::ANNULEE)->whereBetween('date_facture', $jours)->select('id', 'devise'), 'f', 'f.id', '=', 'facture_lignes.facture_id')
                ->groupBy('categorie', 'devise')->orderBy('devise')->orderByRaw('sum(total) desc')
                ->selectRaw('categorie, devise, sum(total) as total')->toBase()->get()
                ->map(fn ($l) => ['service' => $l->categorie, 'devise' => $l->devise, 'total' => (float) $l->total])->all(),

            // « Reprise » : factures déjà payées avant le suivi des paiements.
            'encaisse_par_mode' => Paiement::valides()->whereBetween('recu_le', $heures)
                ->groupBy('mode', 'devise_recue')->orderBy('devise_recue')->orderBy('mode')
                ->selectRaw('mode, devise_recue as devise, sum(montant_recu) as total, count(*) as nombre')->toBase()->get()
                ->map(fn ($l) => ['mode' => $l->mode, 'devise' => $l->devise, 'total' => (float) $l->total, 'nombre' => (int) $l->nombre])->all(),

            // Chaque module actif ajoute ses chiffres.
            'activite' => array_merge(...array_values(Extensions::appeler('rapport.activite', $debut->copy()->startOfDay(), $fin)), ...[[]]),

            'occupation' => Extensions::appeler('rapport.occupation', $debut, $fin)['hospitalisation'] ?? null,
            'impayes' => $this->impayes(),
        ];
    }

    private function impayes(): array
    {
        $ouvertes = Facture::whereIn('statut', [Facture::EN_ATTENTE, Facture::PARTIELLE]);
        $reste = 'montant_total - part_entreprise - montant_paye';

        return [
            'patients' => (clone $ouvertes)->groupBy('devise')->selectRaw("devise, count(*) as nombre, sum({$reste}) as total")->toBase()->get()
                ->map(fn ($l) => ['devise' => $l->devise, 'nombre' => (int) $l->nombre, 'total' => (float) $l->total])->all(),
            'entreprises' => ReleveEntreprise::where('statut', 'Émis')->groupBy('devise')
                ->selectRaw('devise, count(*) as nombre, sum(montant) as total')->toBase()->get()
                ->map(fn ($l) => ['devise' => $l->devise, 'nombre' => (int) $l->nombre, 'total' => (float) $l->total])->all(),
            'factures' => (clone $ouvertes)->orderBy('date_facture')->limit(100)->get()
                ->map(fn (Facture $f) => [
                    'id' => $f->id, 'num_facture' => $f->num_facture, 'date_facture' => substr($f->date_facture, 0, 10),
                    'nom_patient' => $f->nom_patient, 'solde' => $f->solde, 'devise' => $f->devise,
                    'jours' => max(0, (int) Carbon::parse($f->date_facture)->startOfDay()->diffInDays(today())),
                ])->all(),
        ];
    }
}
