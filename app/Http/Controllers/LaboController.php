<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Http\Controllers;

use App\Models\ExamenLabo;
use App\Models\Patient;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class LaboController extends Controller
{
    public function index()
    {
        return Inertia::render('Labo/Index', [
            'examens' => ExamenLabo::with('patient:id,nom_pat')->latest()->paginate(10),
        ]);
    }

    public function create()
    {
        return Inertia::render('Labo/Create', [
            'patients' => Patient::orderBy('nom_pat')->get(['id', 'nom_pat']),
        ]);
    }

    public function store(Request $request)
    {
        ExamenLabo::create($request->validate($this->regles()));

        return redirect()->route('labo.index')->with('success', 'Examen créé avec succès.');
    }

    public function edit(ExamenLabo $labo)
    {
        return Inertia::render('Labo/Edit', [
            'examen'   => $labo->load('resultats'),
            'patients' => Patient::orderBy('nom_pat')->get(['id', 'nom_pat']),
            'statuts'  => ExamenLabo::STATUTS,
        ]);
    }

    /** Met à jour l'examen et remplace la liste de ses résultats. */
    public function update(Request $request, ExamenLabo $labo)
    {
        $validated = $request->validate([
            ...$this->regles($labo),
            'resultats'                    => 'present|array|max:100',
            'resultats.*.parametre'        => 'required|string|max:255',
            'resultats.*.valeur'           => 'required|string|max:255',
            'resultats.*.unite'            => 'nullable|string|max:255',
            'resultats.*.valeur_reference' => 'nullable|string|max:255',
            'resultats.*.interpretation'   => 'nullable|string|max:2000',
        ]);

        DB::transaction(function () use ($labo, $validated) {
            $labo->update(collect($validated)->except('resultats')->all());
            $labo->resultats()->delete();
            $labo->resultats()->createMany($validated['resultats']);
        });

        return redirect()->route('labo.index')->with('success', 'Examen mis à jour avec succès.');
    }

    public function destroy(ExamenLabo $labo)
    {
        $labo->delete();

        return redirect()->route('labo.index')->with('success', 'Examen supprimé avec succès.');
    }

    private function regles(?ExamenLabo $examen = null): array
    {
        return [
            'num_examen'           => ['required', 'string', 'max:255', Tenant::unique('examen_labos', 'num_examen')->ignore($examen)],
            'patient_id'           => ['required', 'integer', Tenant::exists('patients')],
            'medecin_prescripteur' => 'nullable|string|max:255',
            'type_examen'          => 'required|string|max:255',
            'description'          => 'nullable|string|max:5000',
            'statut'               => ['required', Rule::in(ExamenLabo::STATUTS)],
        ];
    }
}
