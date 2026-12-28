<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Http\Controllers;

use App\Modules\Extensions;
use App\Support\Devise;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    /** Chaque module actif apporte ses chiffres par le point d'extension « tableau ». */
    public function index(Request $request)
    {
        $debut = now()->startOfMonth()->subMonths(5);
        $mois = collect(range(0, 5))->map(fn (int $i) => $debut->copy()->addMonths($i));
        $cles = $mois->map->format('Y-m')->all();

        $donnees = array_replace_recursive([
            'stats' => ['patients' => 0, 'consultations' => 0, 'revenus' => [], 'devise' => Devise::parDefaut(Tenant::current()), 'lits_total' => 0, 'lits_occupes' => 0],
            'alertes_stock' => null,
            'recent_factures' => [],
            'recent_patients' => [],
            'chart_data' => ['revenus' => [], 'patients' => []],
        ], ...array_values(Extensions::appeler('tableau', $cles, $request->user())));

        $serie = fn (array $valeurs) => array_map(fn (string $cle) => $valeurs[$cle] ?? 0, $cles);
        $donnees['chart_data'] = [
            'labels' => $mois->map->translatedFormat('M Y')->all(),
            'revenus' => $serie($donnees['chart_data']['revenus']),
            'patients' => $serie($donnees['chart_data']['patients']),
        ];

        return Inertia::render('Dashboard', $donnees);
    }
}
