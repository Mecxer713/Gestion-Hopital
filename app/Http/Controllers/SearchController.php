<?php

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

        // Search patients
        $patients = Patient::where('nom_pat', 'like', "%{$query}%")
            ->orWhere('tel_pat', 'like', "%{$query}%")
            ->take(5)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'type' => 'Patient',
                    'title' => $item->nom_pat,
                    'subtitle' => 'Téléphone: ' . $item->tel_pat,
                    'url' => route('patients.edit', $item->id)
                ];
            });

        // Search consultations
        $consultations = Consultation::where('nomComplet', 'like', "%{$query}%")
            ->orWhere('numF', 'like', "%{$query}%")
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
        $agents = Agent::where('noms', 'like', "%{$query}%")
            ->orWhere('telephone', 'like', "%{$query}%")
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
