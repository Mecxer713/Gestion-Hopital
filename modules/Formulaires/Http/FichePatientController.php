<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Formulaires\Http;

use App\Http\Controllers\Controller;
use App\Support\ChampsLibres;
use App\Support\Tenant;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Modules\Formulaires\Models\FichePatient;
use Modules\Formulaires\Models\Formulaire;
use Modules\Formulaires\Services\ModelesStandard;
use Modules\Patients\Models\Patient;

class FichePatientController extends Controller
{
    public function choisir(Request $request, Patient $patient, ModelesStandard $standards)
    {
        $standards->installer(Tenant::id());

        return Inertia::render('FichesPatient/Choisir', [
            'patient' => $patient->only(['id', 'nom_pat', 'num_dossier']),
            'formulaires' => $this->disponibles($request)->orderBy('titre')->get(['id', 'titre', 'description']),
        ]);
    }

    public function create(Request $request, Patient $patient, int $formulaire)
    {
        $modele = $this->disponibles($request)->findOrFail($formulaire);

        return Inertia::render('FichesPatient/Remplir', ['patient' => $patient->only(['id', 'nom_pat', 'num_dossier']), 'formulaire' => $modele->only(['id', 'titre', 'description', 'champs'])]);
    }

    public function store(Request $request, Patient $patient, int $formulaire)
    {
        $modele = $this->disponibles($request)->findOrFail($formulaire);
        $fiche = FichePatient::create([
            'patient_id' => $patient->id, 'formulaire_id' => $modele->id, 'user_id' => $request->user()->id, 'titre' => $modele->titre, 'clinique' => $modele->clinique, 'champs' => $modele->champs,
            'valeurs' => $this->valeurs($request, $modele->champs),
        ]);

        return redirect()->route('fiches-patient.show', $fiche)->with('success', 'Brouillon enregistré.');
    }

    public function show(Request $request, FichePatient $fiche)
    {
        $this->proteger($request, $fiche);

        return Inertia::render('FichesPatient/Show', ['fiche' => $fiche->load('patient:id,nom_pat,num_dossier', 'user:id,name', 'validePar:id,name', 'avenants'), 'reponses' => ChampsLibres::afficher($fiche->champs, $fiche->valeurs)]);
    }

    public function update(Request $request, FichePatient $fiche)
    {
        $this->proteger($request, $fiche);
        $fiche->update(['valeurs' => $this->valeurs($request, $fiche->champs)]);

        return redirect()->back()->with('success', 'Brouillon enregistré.');
    }

    /** Les questions obligatoires sont exigées ici, pas pendant la rédaction. */
    public function valider(Request $request, FichePatient $fiche)
    {
        $this->proteger($request, $fiche);
        [$regles, $noms] = ChampsLibres::regles($fiche->champs);
        Validator::make(['valeurs' => $fiche->valeurs ?? []], $regles, [], $noms)->validate();
        $fiche->valider($request->user());

        return redirect()->back()->with('success', 'Fiche validée.');
    }

    public function avenant(Request $request, FichePatient $fiche)
    {
        $this->proteger($request, $fiche);
        $fiche->ajouterAvenant($request->user(), ...$request->validate(['motif' => 'required|string|max:255', 'texte' => 'required|string|max:10000']));

        return redirect()->back()->with('success', 'Avenant ajouté.');
    }

    public function destroy(Request $request, FichePatient $fiche)
    {
        $this->proteger($request, $fiche);
        $fiche->delete();

        return redirect()->route('patients.show', $fiche->patient_id)->with('success', 'Brouillon supprimé.');
    }

    public function pdf(Request $request, FichePatient $fiche)
    {
        $this->proteger($request, $fiche);
        $fiche->load('patient', 'user', 'validePar', 'avenants');

        return Pdf::loadView('formulaires::fiche', ['fiche' => $fiche, 'hopital' => $fiche->proprietaite, 'reponses' => ChampsLibres::afficher($fiche->champs, $fiche->valeurs, true)])->stream("fiche-{$fiche->id}.pdf");
    }

    private function disponibles(Request $request)
    {
        return Formulaire::where('actif', true)->where(fn ($q) => $q->whereNull('cle')->orWhere('cle', '!=', Formulaire::DOSSIER))
            ->when(! $request->user()->estSoignant(), fn ($q) => $q->where('clinique', false));
    }

    private function valeurs(Request $request, array $champs): array
    {
        [$regles, $noms] = ChampsLibres::regles($champs, complet: false);

        return $request->validate($regles, [], $noms)['valeurs'] ?? [];
    }

    private function proteger(Request $request, FichePatient $fiche): void
    {
        abort_if($fiche->clinique && ! $request->user()->estSoignant(), 403);
    }
}
