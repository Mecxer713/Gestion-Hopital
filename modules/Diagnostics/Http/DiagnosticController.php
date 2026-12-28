<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Diagnostics\Http;

use App\Http\Controllers\Controller;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Diagnostics\Exports\RapportSanitaireExport;
use Modules\Diagnostics\Models\CodeDiagnostic;
use Modules\Diagnostics\Models\Diagnostic;
use Modules\Diagnostics\Services\RapportSanitaireService;
use Modules\Patients\Models\Patient;

class DiagnosticController extends Controller
{
    public function index(Request $request)
    {
        $filtres = $request->validate(['search' => 'nullable|string|max:255']);

        return Inertia::render('Diagnostics/Index', [
            'diagnostics' => Diagnostic::with('patient:id,nom_pat,num_dossier', 'code', 'auteur:id,name')
                ->when($filtres['search'] ?? null, fn ($q, $terme) => $q->where(fn ($q) => $q
                    ->whereHas('patient', fn ($q) => $q->whereLike('nom_pat', "%{$terme}%"))
                    ->orWhereHas('code', fn ($q) => $q->whereLike('code', "{$terme}%")->orWhereLike('libelle', "%{$terme}%"))))
                ->latest('date')->latest('id')->paginate(20)->withQueryString(),
            'filters' => $filtres,
        ]);
    }

    public function create(Request $request)
    {
        $patient = $request->filled('patient') ? Patient::find($request->integer('patient')) : null;

        return Inertia::render('Diagnostics/Create', [
            'patient' => $patient?->only(['id', 'nom_pat', 'num_dossier']),
            'types' => Diagnostic::TYPES,
            'certitudes' => Diagnostic::CERTITUDES,
            'catalogue_vide' => CodeDiagnostic::where('actif', true)->doesntExist(),
        ]);
    }

    /** Recherche dans le catalogue, par code ou par mot. */
    public function codes(Request $request)
    {
        $terme = trim((string) $request->validate(['q' => 'required|string|max:100'])['q']);

        return CodeDiagnostic::where('actif', true)
            ->where(fn ($q) => $q->whereLike('code', "{$terme}%")->orWhereLike('libelle', "%{$terme}%"))
            ->orderBy('code')->limit(20)->get(['id', 'code', 'libelle', 'a_declarer']);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'patient_id' => ['required', 'integer', Tenant::exists('patients')],
            'code_diagnostic_id' => ['required', 'integer', Tenant::exists('codes_diagnostic', softDeletes: false)->where('actif', true)],
            'date' => 'required|date|before_or_equal:today',
            'type' => ['required', Rule::in(Diagnostic::TYPES)],
            'certitude' => ['required', Rule::in(Diagnostic::CERTITUDES)],
            'note' => 'nullable|string|max:5000',
        ], [], ['code_diagnostic_id' => 'diagnostic']);
        $diagnostic = Diagnostic::create([...$data, 'user_id' => $request->user()->id]);

        $reponse = redirect()->route('patients.show', $data['patient_id']);

        return $diagnostic->code->a_declarer
            ? $reponse->with('warning', "Diagnostic enregistré. {$diagnostic->code->libelle} fait partie des maladies à déclarer à l'autorité sanitaire.")
            : $reponse->with('success', 'Diagnostic enregistré.');
    }

    public function confirmer(Diagnostic $diagnostic)
    {
        $diagnostic->update(['certitude' => 'Confirmé']);

        return redirect()->back()->with('success', 'Diagnostic confirmé.');
    }

    public function destroy(Diagnostic $diagnostic)
    {
        $diagnostic->delete();

        return redirect()->back()->with('success', 'Diagnostic retiré du dossier.');
    }

    public function rapport(Request $request, RapportSanitaireService $rapports)
    {
        $mois = $this->mois($request);

        return Inertia::render('Diagnostics/Rapport', ['mois' => $mois->format('Y-m'), 'rapport' => $rapports->mois($mois)]);
    }

    public function export(Request $request, RapportSanitaireService $rapports)
    {
        $mois = $this->mois($request);

        return Excel::download(new RapportSanitaireExport($rapports->mois($mois), $mois, (string) Tenant::current()?->nom_firme), "rapport-sanitaire-{$mois->format('Y-m')}.xlsx");
    }

    private function mois(Request $request): Carbon
    {
        return Carbon::createFromFormat('!Y-m', $request->validate(['mois' => 'nullable|date_format:Y-m'])['mois'] ?? now()->format('Y-m'));
    }
}
