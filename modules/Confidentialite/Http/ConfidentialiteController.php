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
    public function index(Request $request)
    {
        $filtres = $request->validate(['search' => 'nullable|string|max:255', 'du' => 'nullable|date', 'au' => 'nullable|date']);

        return Inertia::render('Confidentialite/Index', [
            'acces' => AccesDossier::with('patient:id,nom_pat,num_dossier')->latest('le')->latest('id')
                ->when($filtres['search'] ?? null, fn ($q, $terme) => $q->where(fn ($q) => $q->whereLike('acteur', "%{$terme}%")
                    ->orWhereHas('patient', fn ($q) => $q->where(fn ($q) => $q->whereLike('nom_pat', "%{$terme}%")->orWhereLike('num_dossier', "%{$terme}%")))))
                ->when($filtres['du'] ?? null, fn ($q, $du) => $q->where('le', '>=', $du))
                ->when($filtres['au'] ?? null, fn ($q, $au) => $q->where('le', '<=', "{$au} 23:59:59"))
                ->paginate(30)->withQueryString(),
            'filters' => $filtres,
        ]);
    }

    public function show(Request $request, Patient $patient)
    {
        $admin = $request->user()->hasAnyRole(['SuperAdmin', 'Admin']);

        return Inertia::render('Confidentialite/Patient', [
            'patient' => $patient->only(['id', 'nom_pat', 'num_dossier']),
            'objets' => collect(Consentement::OBJETS)->map(fn (string $libelle, string $cle) => ['cle' => $cle, 'libelle' => $libelle, 'accorde' => $patient->consent($cle)])->values(),
            'modes' => Consentement::MODES,
            'historique' => Consentement::with('user:id,name')->where('patient_id', $patient->id)->latest('id')->limit(100)->get(),
            'acces' => $admin ? AccesDossier::where('patient_id', $patient->id)->latest('le')->latest('id')->limit(200)->get() : null,
            'copie' => $this->peutCopier($request),
        ]);
    }

    public function store(Request $request, Patient $patient)
    {
        Consentement::create([...$request->validate([
            'objet' => ['required', Rule::in(array_keys(Consentement::OBJETS))],
            'accorde' => 'required|boolean',
            'mode' => ['required', Rule::in(Consentement::MODES)],
            'note' => 'nullable|string|max:255',
        ]), 'patient_id' => $patient->id, 'user_id' => $request->user()->id]);

        return redirect()->back()->with('success', 'Choix du patient enregistré.');
    }

    /** Copie complète à remettre au patient qui la demande : PDF à lire, JSON à réutiliser ailleurs. */
    public function copie(Request $request, Patient $patient)
    {
        abort_unless($this->peutCopier($request), 403);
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

    /** Un médecin copie la partie médicale ; un administrateur, le dossier entier. */
    private function peutCopier(Request $request): bool
    {
        return $request->user()->hasAnyRole(['SuperAdmin', 'Admin', 'Médecin']);
    }
}
