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
use App\Models\Ordonnance;
use App\Support\Tenant;
use Barryvdh\DomPDF\Facade\Pdf;

class OrdonnanceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Ordonnance::latest();

        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereLike('num_ordonnance', "%{$search}%")
                  ->orWhereLike('nom_malade', "%{$search}%")
                  ->orWhereLike('nom_medecin', "%{$search}%");
            });
        }

        $ordonnances = $query->paginate(10)->withQueryString();

        return Inertia::render('Ordonnances/Index', [
            'ordonnances' => $ordonnances,
            'filters'  => $request->only(['search'])
        ]);
    }

    public function create()
    {
        return Inertia::render('Ordonnances/Create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'num_ordonnance' => ['required', 'string', Tenant::unique('ordonnances', 'num_ordonnance')],
            'nom_malade' => 'required|string',
            'age' => 'required|integer',
            'sexe' => 'required|string',
            'poids' => 'required|numeric|min:0|max:500',
            'datedes' => 'required|date',
            'nom_medecin' => 'required|string',
            'medicaments' => 'required|string|max:10000',
            'prix_tot' => 'required|numeric|min:0',
        ]);

        Ordonnance::create($validated);

        return redirect()->route('ordonnances.index')->with('success', 'Ordonnance créée avec succès.');
    }

    public function edit(Ordonnance $ordonnance)
    {
        return Inertia::render('Ordonnances/Edit', [
            'ordonnance' => $ordonnance
        ]);
    }

    public function update(Request $request, Ordonnance $ordonnance)
    {
        $validated = $request->validate([
            'num_ordonnance' => ['required', 'string', Tenant::unique('ordonnances', 'num_ordonnance')->ignore($ordonnance)],
            'nom_malade' => 'required|string',
            'age' => 'required|integer',
            'sexe' => 'required|string',
            'poids' => 'required|numeric|min:0|max:500',
            'datedes' => 'required|date',
            'nom_medecin' => 'required|string',
            'medicaments' => 'required|string|max:10000',
            'prix_tot' => 'required|numeric|min:0',
        ]);

        $ordonnance->update($validated);

        return redirect()->route('ordonnances.index')->with('success', 'Ordonnance mise à jour avec succès.');
    }

    public function destroy(Ordonnance $ordonnance)
    {
        $ordonnance->delete();
        return redirect()->route('ordonnances.index')->with('success', 'Ordonnance supprimée avec succès.');
    }

    public function generatePdf(Ordonnance $ordonnance)
    {
        $pdf = Pdf::loadView('pdf.ordonnance', [
            'ordonnance' => $ordonnance,
            'hopital'    => $ordonnance->proprietaite,
            // Évite « Dr. Dr. Dupont » quand le titre est déjà saisi.
            'medecin'    => preg_match('/^dr\b/i', $ordonnance->nom_medecin) ? $ordonnance->nom_medecin : 'Dr. ' . $ordonnance->nom_medecin,
        ]);
        return $pdf->stream('ordonnance-' . $ordonnance->num_ordonnance . '.pdf');
    }
}
