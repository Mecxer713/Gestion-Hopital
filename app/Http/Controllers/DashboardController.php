<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Patient;
use App\Models\Consultation;
use App\Models\Facture;
use App\Models\Chambre;
use App\Models\Hebergement;
use App\Models\Produit;
use App\Services\FacturationService;
use App\Support\Tenant;

class DashboardController extends Controller
{
    public function index(FacturationService $facturation)
    {
        $devise = $facturation->deviseParDefaut(Tenant::current());

        // KPIs
        $totalPatients = Patient::count();
        $totalConsultations = Consultation::count();
        // Un total par devise : additionner des USD et des CDF n'a pas de sens.
        $revenusParDevise = Facture::where('statut', 'Payée')
            ->groupBy('devise')
            ->selectRaw('devise, sum(montant_total) as total')
            ->toBase()->get()
            ->groupBy(fn ($r) => $r->devise ?: $devise)
            ->map(fn ($lignes) => (float) $lignes->sum('total'));
        
        // Occupation des lits
        $totalLits = (int) Chambre::sum('capacite');
        $litsOccupes = Hebergement::enCours()->count();

        // Activité récente (les 5 dernières factures)
        $recentFactures = Facture::latest()->take(5)->get();

        // Les 5 derniers patients enregistrés
        $recentPatients = Patient::latest()->take(5)->get();

        // Données pour les graphiques (6 derniers mois)
        $sixMonthsAgo = now()->startOfMonth()->subMonths(5);

        // Initialisation des tableaux avec les 6 derniers mois (Y-m)
        $revenusParMois = [];
        $patientsParMois = [];
        $labelsMois = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->startOfMonth()->subMonths($i);
            $monthKey = $date->format('Y-m');
            $labelsMois[] = $date->translatedFormat('M Y'); // ex: Jan 2024
            $revenusParMois[$monthKey] = 0;
            $patientsParMois[$monthKey] = 0;
        }

        // Récupération des revenus (courbe dans la devise par défaut)
        $factures = Facture::where('statut', 'Payée')
            ->where(fn ($q) => $q->where('devise', $devise)->orWhereNull('devise'))
            ->where('created_at', '>=', $sixMonthsAgo)
            ->get(['id', 'created_at', 'montant_total']);
        foreach ($factures as $facture) {
            $monthKey = $facture->created_at->format('Y-m');
            if (isset($revenusParMois[$monthKey])) {
                $revenusParMois[$monthKey] += $facture->montant_total;
            }
        }

        // Récupération des patients
        $patients = Patient::where('created_at', '>=', $sixMonthsAgo)
            ->get(['id', 'created_at']);
        foreach ($patients as $patient) {
            $monthKey = $patient->created_at->format('Y-m');
            if (isset($patientsParMois[$monthKey])) {
                $patientsParMois[$monthKey]++;
            }
        }

        return Inertia::render('Dashboard', [
            'stats' => [
                'patients' => $totalPatients,
                'consultations' => $totalConsultations,
                'revenus' => $revenusParDevise,
                'devise' => $devise,
                'lits_total' => $totalLits,
                'lits_occupes' => $litsOccupes,
            ],
            'alertes_stock' => $this->alertesStock(),
            'recent_factures' => $recentFactures,
            'recent_patients' => $recentPatients,
            'chart_data' => [
                'labels' => $labelsMois,
                'revenus' => array_values($revenusParMois),
                'patients' => array_values($patientsParMois),
            ]
        ]);
    }

    /** Produits sous le seuil minimum ou périmés (gestionnaires de la pharmacie). */
    private function alertesStock(): ?array
    {
        if (! auth()->user()->hasAnyRole(['SuperAdmin', 'Admin'])) {
            return null;
        }

        // Quantités et seuils sont stockés en texte : la comparaison se fait en PHP.
        $produits = Produit::get(['id', 'quantite', 'seuil_min', 'date_expiration']);
        $aujourdhui = now()->toDateString();

        return [
            'stock_faible' => $produits->filter(fn ($p) => (int) $p->quantite <= (int) $p->seuil_min)->count(),
            'perimes' => $produits->filter(fn ($p) => $p->date_expiration && $p->date_expiration < $aujourdhui)->count(),
        ];
    }
}
