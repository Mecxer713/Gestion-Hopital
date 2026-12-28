<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\Consultation;
use App\Models\Agent;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SearchController extends Controller
{
    public function index(Request $request)
    {
        $query = $request->input('q');
        
        if (!$query) {
            return Inertia::render('Search', [
                'query' => '',
                'results' => []
            ]);
        }

        // Chaque rôle ne trouve que ce qu'il a le droit d'ouvrir.
        $user = $request->user();

        // Search patients
        $patients = ! $user->hasAnyRole(['SuperAdmin', 'Admin', 'Médecin', 'Infirmier', 'Réceptionniste', 'Comptable']) ? [] : Patient::whereLike('nom_pat', "%{$query}%")
            ->orWhereLike('tel_pat', "%{$query}%")
            ->orWhereLike('num_dossier', "%{$query}%")
            ->take(5)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'type' => 'Patient',
                    'title' => $item->nom_pat,
                    'subtitle' => $item->num_dossier . ' · ' . $item->tel_pat,
                    'url' => route('patients.show', $item->id)
                ];
            });

        // Search consultations
        $consultations = ! $user->hasAnyRole(['SuperAdmin', 'Admin', 'Médecin', 'Infirmier']) ? [] : Consultation::whereLike('nomComplet', "%{$query}%")
            ->orWhereLike('numF', "%{$query}%")
            ->take(5)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'type' => 'Consultation',
                    'title' => $item->nomComplet,
                    'subtitle' => 'Fiche No: ' . $item->numF,
                    'url' => route('consultations.edit', $item->id)
                ];
            });

        // Search agents
        $agents = ! $user->hasAnyRole(['SuperAdmin', 'Admin']) ? [] : Agent::whereLike('noms', "%{$query}%")
            ->orWhereLike('telephone', "%{$query}%")
            ->take(5)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'type' => 'Agent',
                    'title' => $item->noms,
                    'subtitle' => 'Catégorie: ' . $item->categorie,
                    'url' => route('agents.edit', $item->id)
                ];
            });

        $results = collect()->concat($patients)->concat($consultations)->concat($agents);

        return Inertia::render('Search', [
            'query' => $query,
            'results' => $results
        ]);
    }
}
