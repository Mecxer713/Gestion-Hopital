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
use App\Models\Chambre;
use App\Models\Hebergement;
use App\Support\Tenant;
use Illuminate\Validation\Rules\Unique;

class ChambreController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $chambres = Chambre::latest()->paginate(10);
        return Inertia::render('Chambres/Index', [
            'chambres' => $chambres
        ]);
    }

    public function create()
    {
        return Inertia::render('Chambres/Create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'localisation' => 'required|string',
            'numero' => ['required', 'integer', $this->numeroUnique()],
            'capacite' => 'required|integer|min:1',
            'etat' => 'boolean',
        ]);

        Chambre::create($validated);

        return redirect()->route('chambres.index')->with('success', 'Chambre créée avec succès.');
    }

    public function edit(Chambre $chambre)
    {
        return Inertia::render('Chambres/Edit', [
            'chambre' => $chambre
        ]);
    }

    public function update(Request $request, Chambre $chambre)
    {
        $validated = $request->validate([
            'localisation' => 'required|string',
            'numero' => ['required', 'integer', $this->numeroUnique()->ignore($chambre)],
            'capacite' => 'required|integer|min:1',
            'etat' => 'boolean',
        ]);

        $chambre->update($validated);

        return redirect()->route('chambres.index')->with('success', 'Chambre mise à jour avec succès.');
    }

    public function destroy(Chambre $chambre)
    {
        if (Hebergement::enCours()->where('chambre_id', $chambre->id)->exists()) {
            return redirect()->route('chambres.index')->with('error', 'Cette chambre accueille encore des patients.');
        }

        $chambre->delete();
        return redirect()->route('chambres.index')->with('success', 'Chambre supprimée avec succès.');
    }

    /** Deux hôpitaux peuvent avoir le même numéro de chambre. */
    private function numeroUnique(): Unique
    {
        return Tenant::unique('chambres', 'numero')->withoutTrashed();
    }
}
