<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Services;

use App\Models\Chambre;
use App\Models\Consultation;
use App\Models\ExamenLabo;
use App\Models\Facture;
use App\Models\FactureLigne;
use App\Models\Hebergement;
use App\Models\Ordonnance;
use App\Models\Paiement;
use App\Models\Patient;
use App\Models\ReleveEntreprise;
use App\Models\RendezVous;
use Illuminate\Support\Carbon;

class RapportService
{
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
                ->groupBy('mode', 'devise')->orderBy('devise')->orderBy('mode')
                ->selectRaw('mode, devise, sum(montant) as total, count(*) as nombre')->toBase()->get()
                ->map(fn ($l) => ['mode' => $l->mode, 'devise' => $l->devise, 'total' => (float) $l->total, 'nombre' => (int) $l->nombre])->all(),

            'activite' => [
                'Nouveaux patients' => Patient::whereBetween('created_at', $heures)->count(),
                'Consultations' => Consultation::whereBetween('dateCreation', $jours)->count(),
                'Examens de laboratoire' => ExamenLabo::whereBetween('created_at', $heures)->count(),
                'Ordonnances' => Ordonnance::whereBetween('datedes', $jours)->count(),
                'Admissions' => Hebergement::whereBetween('dateCreation', $jours)->count(),
                'Sorties' => Hebergement::whereBetween('dateSortie', $jours)->count(),
                'Rendez-vous' => RendezVous::whereBetween('date_heure', $heures)->count(),
                'Rendez-vous manqués' => RendezVous::whereBetween('date_heure', $heures)->where('statut', 'Absent')->count(),
            ],

            'occupation' => $this->occupation($debut, $fin),
            'impayes' => $this->impayes(),
        ];
    }

    /** Nuits occupées sur nuits possibles, avec le nombre de lits actuel. */
    private function occupation(Carbon $debut, Carbon $fin): array
    {
        $apresFin = $fin->copy()->addDay()->startOfDay();
        $limite = $apresFin->min(Carbon::tomorrow());
        $nuits = max(0, (int) $debut->diffInDays($limite));

        $occupees = 0;
        if ($nuits > 0) {
            foreach (Hebergement::where('dateCreation', '<', $limite->toDateString())
                ->where(fn ($q) => $q->whereNull('dateSortie')->orWhere('dateSortie', '>', $debut->toDateString()))
                ->get(['id', 'dateCreation', 'dateSortie']) as $sejour) {
                $entree = Carbon::parse($sejour->dateCreation)->max($debut);
                $sortie = $sejour->dateSortie ? Carbon::parse($sejour->dateSortie)->min($limite) : $limite;
                $occupees += max(0, (int) $entree->diffInDays($sortie));
            }
        }

        $lits = (int) Chambre::sum('capacite');
        $possibles = $lits * $nuits;

        return ['lits' => $lits, 'nuits_occupees' => $occupees, 'nuits_possibles' => $possibles, 'taux' => $possibles ? round(100 * $occupees / $possibles, 1) : null];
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
