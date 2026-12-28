<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Http\Controllers;

use App\Models\Chambre;
use App\Models\Fiche;
use App\Models\Hebergement;
use App\Services\HebergementService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Inertia\Inertia;

class HebergementController extends Controller
{
    public function __construct(private HebergementService $service) {}

    public function index()
    {
        return Inertia::render('Hebergements/Index', [
            'hebergements' => Hebergement::latest()->paginate(10),
        ]);
    }

    public function create()
    {
        return Inertia::render('Hebergements/Create', [
            'fiches'   => Fiche::latest()->get(['id', 'numF', 'nomComplet']),
            'chambres' => Chambre::where('etat', false)->get(['id', 'numero', 'localisation', 'capacite']),
        ]);
    }

    public function store(Request $request)
    {
        $this->service->admettre($this->valider($request));

        return redirect()->route('hebergements.index')->with('success', 'Hébergement créé avec succès.');
    }

    public function edit(Hebergement $hebergement)
    {
        return Inertia::render('Hebergements/Edit', [
            'hebergement' => $hebergement,
            'fiches'      => Fiche::latest()->get(['id', 'numF', 'nomComplet']),
            'chambres'    => Chambre::all(['id', 'numero', 'localisation', 'capacite', 'etat']),
        ]);
    }

    public function update(Request $request, Hebergement $hebergement)
    {
        $this->service->modifier($hebergement, $this->valider($request));

        return redirect()->route('hebergements.index')->with('success', 'Hébergement mis à jour avec succès.');
    }

    /** Enregistre la sortie du patient et libère son lit. */
    public function sortie(Hebergement $hebergement)
    {
        if ($hebergement->dateSortie) {
            return redirect()->back()->with('error', 'La sortie de ce patient est déjà enregistrée.');
        }

        $this->service->enregistrerSortie($hebergement, now()->toDateString());

        return redirect()->back()->with('success', 'Sortie enregistrée, le lit est libéré.');
    }

    public function destroy(Hebergement $hebergement)
    {
        $this->service->supprimer($hebergement);

        return redirect()->route('hebergements.index')->with('success', 'Hébergement supprimé avec succès.');
    }

    private function valider(Request $request): array
    {
        return $request->validate([
            'dateCreation' => 'required|date',
            'numF'         => ['required', 'string', Tenant::exists('fiches', 'numF')],
            'chambre_id'   => ['required', 'integer', Tenant::exists('chambres')],
            'motif'        => 'required|string|max:2000',
        ]);
    }
}
