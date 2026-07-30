<?php

namespace App\Http\Controllers;

use App\Models\ExamenLabo;
use App\Models\Patient;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LaboController extends Controller
{
    public function index()
    {
        $examens = ExamenLabo::with('patient')->latest()->paginate(10);
        return Inertia::render('Labo/Index', ['examens' => $examens]);
    }

    public function create()
    {
        $patients = Patient::all(['id', 'nom', 'post_nom', 'prenom']);
        return Inertia::render('Labo/Create', ['patients' => $patients]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'num_examen' => 'required|string|unique:examen_labos',
            'patient_id' => 'required|exists:patients,id',
            'medecin_prescripteur' => 'nullable|string',
            'type_examen' => 'required|string',
            'description' => 'nullable|string',
            'statut' => 'required|string',
        ]);

        ExamenLabo::create($validated);

        return redirect()->route('labo.index')->with('success', 'Examen créé avec succès.');
    }

    public function show(ExamenLabo $examen)
    {
        $examen->load(['patient', 'resultats']);
        return Inertia::render('Labo/Show', ['examen' => $examen]);
    }
}
