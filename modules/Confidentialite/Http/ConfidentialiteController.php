<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Confidentialite\Http;

use App\Http\Controllers\Controller;
use App\Modules\Extensions;
use App\Support\Listes;
use App\Support\Tableau;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Modules\Confidentialite\Models\AccesDossier;
use Modules\Confidentialite\Models\Consentement;
use Modules\Patients\Models\Patient;

class ConfidentialiteController extends Controller
{
    /** Journal de tous les dossiers de l'hôpital (administrateurs). */
    public function index()
    {
        return Tableau::de(AccesDossier::with('patient:id,nom_pat,num_dossier')->latest('le')->latest('id'), 'ACCES')
            ->chercher('Agent, patient ou dossier', 'acteur', 'patient.nom_pat', 'patient.num_dossier')
            ->dates('le', 'Accès')
            ->excel('acces-dossiers', [
                'Date' => 'le', 'Qui' => 'acteur', 'Rôle' => 'role', 'Action' => 'action', 'Sur' => 'objet', 'Dossier' => 'patient.num_dossier', 'Patient' => 'patient.nom_pat', 'Adresse IP' => 'ip',
            ])
            ->rendre('Confidentialite/Index', 'acces', par: 30);
    }

    public function show(Request $request, Patient $patient)
    {
        $admin = $request->user()->can('ACCES:READ');

        return Inertia::render('Confidentialite/Patient', [
            'patient' => $patient->only(['id', 'nom_pat', 'num_dossier']),
            'objets' => collect(Consentement::OBJETS)->map(fn (string $libelle, string $cle) => ['cle' => $cle, 'libelle' => $libelle, 'accorde' => $patient->consent($cle)])->values(),
            'modes' => Listes::valeurs('confidentialite.modes'),
            'historique' => Consentement::with('user:id,name')->where('patient_id', $patient->id)->latest('id')->limit(100)->get(),
            'acces' => $admin ? AccesDossier::where('patient_id', $patient->id)->latest('le')->latest('id')->limit(200)->get() : null,
            'copie' => $request->user()->can('COPIE_DOSSIER:EXPORT'),
        ]);
    }

    public function store(Request $request, Patient $patient)
    {
        Consentement::create([...$request->validate([
            'objet' => ['required', Rule::in(array_keys(Consentement::OBJETS))],
            'accorde' => 'required|boolean',
            'mode' => ['required', Listes::regle('confidentialite.modes')],
            'note' => 'nullable|string|max:255',
        ]), 'patient_id' => $patient->id, 'user_id' => $request->user()->id]);

        return redirect()->back()->with('success', 'Choix du patient enregistré.');
    }

    /** Copie complète à remettre au patient qui la demande : PDF à lire, JSON à réutiliser ailleurs. */
    public function copie(Request $request, Patient $patient)
    {
        $request->validate(['format' => 'nullable|in:pdf,json']);

        $user = $request->user();
        $patient->makeVisible(Patient::CHAMPS_MEDICAUX);
        $rubriques = collect(Extensions::appeler('patient.dossier', $patient, $user, null))->sortBy('ordre')
            ->map(fn (array $r) => ['titre' => $r['titre'], 'colonnes' => array_values(array_filter($r['colonnes'], fn ($c) => $c['label'] !== '')), 'lignes' => collect($r['lignes'])->all()]);
        $nom = "dossier-{$patient->num_dossier}";

        if ($request->input('format') === 'json') {
            return response()->json([
                'hopital' => $patient->proprietaite->nom_firme, 'exporte_le' => now()->toIso8601String(),
                'patient' => $patient->attributesToArray(),
                'rubriques' => $rubriques->map(fn ($r) => array_map(fn ($l) => array_map(fn ($v) => is_array($v) && isset($v['url']) ? $v['texte'] : $v, $l), $r['lignes'])),
            ], options: JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)->header('Content-Disposition', "attachment; filename={$nom}.json");
        }

        return Pdf::loadView('confidentialite::dossier', ['patient' => $patient, 'rubriques' => $rubriques, 'hopital' => $patient->proprietaite])
            ->setPaper('a4', 'landscape')->download("{$nom}.pdf");
    }
}
