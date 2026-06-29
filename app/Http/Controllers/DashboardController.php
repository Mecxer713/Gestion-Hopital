<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Patient;
use App\Models\Consultation;
use App\Models\Facture;
use App\Models\Chambre;
use App\Models\Hebergement;

class DashboardController extends Controller
{
    public function index()
    {
        // KPIs
        $totalPatients = Patient::count();
        $totalConsultations = Consultation::count();
        $revenusTotal = Facture::where('statut', 'Payée')->sum('montant_total');
        
        // Occupation des lits
        $totalLits = Chambre::sum('nombreLit');
        // Un hébergement est considéré en cours si dateSortie est nulle ou dans le futur
        $litsOccupes = Hebergement::whereNull('dateSortie')->orWhere('dateSortie', '>=', now())->count();

        // Activité récente (les 5 dernières factures)
        $recentFactures = Facture::latest()->take(5)->get();

        // Les 5 derniers patients enregistrés
        $recentPatients = Patient::latest()->take(5)->get();

        // Données pour les graphiques (6 derniers mois)
        $sixMonthsAgo = now()->subMonths(5)->startOfMonth();

        // Initialisation des tableaux avec les 6 derniers mois (Y-m)
        $revenusParMois = [];
        $patientsParMois = [];
        $labelsMois = [];
        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $monthKey = $date->format('Y-m');
            $labelsMois[] = $date->translatedFormat('M Y'); // ex: Jan 2024
            $revenusParMois[$monthKey] = 0;
            $patientsParMois[$monthKey] = 0;
        }

        // Récupération des revenus
        $factures = Facture::where('statut', 'Payée')
            ->where('created_at', '>=', $sixMonthsAgo)
            ->get();
        foreach ($factures as $facture) {
            $monthKey = $facture->created_at->format('Y-m');
            if (isset($revenusParMois[$monthKey])) {
                $revenusParMois[$monthKey] += $facture->montant_total;
            }
        }

        // Récupération des patients
        $patients = Patient::where('created_at', '>=', $sixMonthsAgo)
            ->get();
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
                'revenus' => $revenusTotal,
                'lits_total' => $totalLits,
                'lits_occupes' => $litsOccupes,
            ],
            'recent_factures' => $recentFactures,
            'recent_patients' => $recentPatients,
            'chart_data' => [
                'labels' => $labelsMois,
                'revenus' => array_values($revenusParMois),
                'patients' => array_values($patientsParMois),
            ]
        ]);
    }
}
