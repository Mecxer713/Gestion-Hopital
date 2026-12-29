<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Soins\Http;

use App\Http\Controllers\Controller;
use App\Support\Tableau;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Patients\Models\Patient;
use Modules\Soins\Models\Fiche;

class FicheController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return Tableau::de(Fiche::latest()->latest('id'), 'CONSTANTES')
            ->chercher('Patient ou numéro de fiche', 'nomComplet', 'numF')
            ->choix('etat', 'État', ['validee' => 'Validée', 'brouillon' => 'Brouillon'], fn ($q, $etat) => $q->whereNull('valide_le', not: $etat === 'validee'))
            ->dates('dateCreation', 'Fiche')
            ->excel('fiches-medicales', [
                'Fiche' => 'numF', 'Date' => 'dateCreation', 'Patient' => 'nomComplet', 'Âge' => 'age', 'Adresse' => 'adresse', 'Poids (kg)' => 'poids', 'Température (°C)' => 'temperature',
                'Taille' => 'taille', 'État' => fn ($f) => $f->valide_le ? 'Validée' : 'Brouillon',
            ])
            ->rendre('Fiches/Index', 'fiches');
    }

    public function create()
    {
        $patients = Patient::latest()->get(['id', 'nom_pat', 'age_pat', 'date_naissance', 'adresse_pat']);
        return Inertia::render('Fiches/Create', [
            'patients' => $patients
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'numF' => ['required', 'string', Tenant::unique('fiches', 'numF')],
            'dateCreation' => 'required|date',
            'nomComplet' => 'required|string',
            'age' => 'required|integer|min:0|max:150',
            'adresse' => 'required|string',
            'poids' => 'required|numeric',
            'temperature' => 'required|numeric',
            'taille' => 'required|numeric',
            'numP' => ['required', 'integer', Tenant::exists('patients')],
        ]);

        Fiche::create($validated);

        return redirect()->route('fiches.index')->with('success', 'Fiche médicale créée avec succès.');
    }

    public function edit(Fiche $fiche)
    {
        $patients = Patient::latest()->get(['id', 'nom_pat', 'age_pat', 'date_naissance', 'adresse_pat']);
        return Inertia::render('Fiches/Edit', [
            'fiche' => $fiche->load('validePar:id,name'),
            'patients' => $patients
        ]);
    }

    public function update(Request $request, Fiche $fiche)
    {
        $validated = $request->validate([
            'numF' => ['required', 'string', Tenant::unique('fiches', 'numF')->ignore($fiche)],
            'dateCreation' => 'required|date',
            'nomComplet' => 'required|string',
            'age' => 'required|integer|min:0|max:150',
            'adresse' => 'required|string',
            'poids' => 'required|numeric',
            'temperature' => 'required|numeric',
            'taille' => 'required|numeric',
            'numP' => ['required', 'integer', Tenant::exists('patients')],
        ]);

        $fiche->update($validated);

        return redirect()->route('fiches.index')->with('success', 'Fiche médicale mise à jour avec succès.');
    }

    public function valider(Request $request, Fiche $fiche)
    {
        $fiche->valider($request->user());

        return redirect()->back()->with('success', 'Fiche validée. Elle ne se modifie plus.');
    }

    public function destroy(Fiche $fiche)
    {
        $fiche->delete();
        return redirect()->route('fiches.index')->with('success', 'Fiche médicale supprimée avec succès.');
    }
}
