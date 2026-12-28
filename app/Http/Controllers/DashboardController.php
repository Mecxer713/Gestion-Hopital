<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Http\Controllers;

use App\Modules\Extensions;
use App\Modules\Statistiques;
use App\Support\Devise;
use App\Support\Periode;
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
            // Un chiffre absent n'est pas affiché : la personne n'y a pas droit, ou le module est arrêté.
            'stats' => ['devise' => Devise::parDefaut(Tenant::current())],
            'alertes_stock' => null,
            'recent_factures' => [],
            'recent_patients' => [],
            'chart_data' => [],
        ], ...array_values(Extensions::appeler('tableau', $cles, $request->user())));

        $serie = fn (array $valeurs) => array_map(fn (string $cle) => $valeurs[$cle] ?? 0, $cles);
        $donnees['chart_data'] = [
            'labels' => $mois->map->translatedFormat('M Y')->all(),
            ...array_map($serie, $donnees['chart_data']),
        ];
        $periode = Periode::depuis($request, 'semestre');

        return Inertia::render('Dashboard', [
            ...$donnees,
            'periode' => $periode->pourPage(),
            'choix' => Periode::CHOIX,
            // Chargés après la page, pour qu'elle s'ouvre tout de suite.
            'graphiques' => Inertia::defer(fn () => array_merge([], ...array_values(array_map(fn (Statistiques $s) => $s->tableauDeBord($periode), Statistiques::pour($request->user()))))),
        ]);
    }
}
