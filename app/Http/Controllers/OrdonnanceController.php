<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Ordonnance;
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
                $q->where('num_ordonnance', 'like', "%{$search}%")
                  ->orWhere('nom_malade', 'like', "%{$search}%")
                  ->orWhere('nom_medecin', 'like', "%{$search}%");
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
            'num_ordonnance' => 'required|string|unique:ordonnances',
            'nom_malade' => 'required|string',
            'age' => 'required|integer',
            'sexe' => 'required|string',
            'poids' => 'required|integer',
            'datedes' => 'required|string',
            'nom_medecin' => 'required|string',
            'medicaments' => 'required|string',
            'prix_tot' => 'required|string',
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
            'num_ordonnance' => 'required|string|unique:ordonnances,num_ordonnance,' . $ordonnance->id,
            'nom_malade' => 'required|string',
            'age' => 'required|integer',
            'sexe' => 'required|string',
            'poids' => 'required|integer',
            'datedes' => 'required|string',
            'nom_medecin' => 'required|string',
            'medicaments' => 'required|string',
            'prix_tot' => 'required|string',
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
        $pdf = Pdf::loadView('pdf.ordonnance', compact('ordonnance'));
        return $pdf->stream('ordonnance-' . $ordonnance->num_ordonnance . '.pdf');
    }
}
