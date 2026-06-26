<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PatientController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $patients = Patient::latest()->get();
        return Inertia::render('Patients/Index', [
            'patients' => $patients
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return Inertia::render('Patients/Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nom_pat' => 'required|string|max:255',
            'age_pat' => 'required|string|max:255',
            'adresse_pat' => 'required|string|max:255',
            'tel_pat' => 'required|string|max:255',
            'type_pat' => 'required|string|max:255',
            'entreprise' => 'nullable|string|max:255',
        ]);

        $validated['user_id'] = $request->user()->id;

        Patient::create($validated);

        return redirect()->route('patients.index')->with('success', 'Patient créé avec succès.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Patient $patient)
    {
        // 
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Patient $patient)
    {
        return Inertia::render('Patients/Edit', [
            'patient' => $patient
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Patient $patient)
    {
        $validated = $request->validate([
            'nom_pat' => 'required|string|max:255',
            'age_pat' => 'required|string|max:255',
            'adresse_pat' => 'required|string|max:255',
            'tel_pat' => 'required|string|max:255',
            'type_pat' => 'required|string|max:255',
            'entreprise' => 'nullable|string|max:255',
        ]);

        $patient->update($validated);

        return redirect()->route('patients.index')->with('success', 'Patient mis à jour avec succès.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Patient $patient)
    {
        $patient->delete();

        return redirect()->route('patients.index')->with('success', 'Patient supprimé avec succès.');
    }
}
