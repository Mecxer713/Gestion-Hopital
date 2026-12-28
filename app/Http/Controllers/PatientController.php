<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Http\Controllers;

use App\Exports\PatientsExport;
use App\Http\Requests\StorePatientRequest;
use App\Http\Requests\UpdatePatientRequest;
use App\Models\Entreprise;
use App\Models\Facture;
use App\Models\Ordonnance;
use App\Models\Patient;
use App\Services\PatientService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class PatientController extends Controller
{
    public function __construct(private PatientService $service) {}

    public function index(Request $request)
    {
        return Inertia::render('Patients/Index', [
            'patients' => $this->filtrer((string) $request->input('search'))->latest()->paginate(10)->withQueryString(),
            'filters' => $request->only('search'),
        ]);
    }

    /** Recherche rapide utilisée par les formulaires (facture, ordonnance...). */
    public function recherche(Request $request)
    {
        $soignant = $request->user()->estSoignant();

        return $this->filtrer((string) $request->input('q'))
            ->with('societe')->orderBy('nom_pat')->limit(15)->get()
            ->map(fn (Patient $p) => [...$this->resume($p, $soignant), 'convention' => $p->conventionActive()]);
    }

    /** Dossier complet : chaque rôle n'y voit que ce que ses modules lui montrent déjà. */
    public function show(Request $request, Patient $patient)
    {
        $user = $request->user();
        $soignant = $user->estSoignant();
        $agenda = $user->hasAnyRole(['SuperAdmin', 'Admin', 'Médecin', 'Infirmier', 'Réceptionniste']);

        return Inertia::render('Patients/Show', [
            'patient' => $this->detail($patient, $soignant),
            'soignant' => $soignant,
            'dossier' => array_filter([
                'consultations' => $soignant ? $patient->consultations()->latest('dateCreation')->limit(50)->get() : null,
                'ordonnances' => $soignant ? $patient->ordonnances()->latest('datedes')->limit(50)->get() : null,
                'examens' => $soignant ? $patient->examens()->with('resultats')->latest()->limit(50)->get() : null,
                'fiches' => $soignant ? $patient->fiches()->latest('dateCreation')->limit(50)->get() : null,
                'hebergements' => $agenda ? $patient->hebergements()->latest('dateCreation')->limit(50)->get() : null,
                'rendezvous' => $agenda ? $patient->rendezVous()->with('medecin:id,name')->latest('date_heure')->limit(50)->get()
                    ->map(fn ($r) => ['id' => $r->id, 'date_heure' => $r->date_heure->format('Y-m-d H:i'), 'medecin' => $r->medecin?->name, 'motif' => $r->motif, 'statut' => $r->statut]) : null,
                'factures' => $user->gereFinances() ? $patient->factures()->latest('date_facture')->limit(50)->get() : null,
            ], fn ($liste) => $liste !== null),
        ]);
    }

    public function create()
    {
        return Inertia::render('Patients/Create', $this->options());
    }

    public function store(StorePatientRequest $request)
    {
        $patient = Patient::create($request->validated());

        return redirect()->route('patients.show', $patient)->with('success', "Patient créé : dossier {$patient->num_dossier}.");
    }

    public function edit(Request $request, Patient $patient)
    {
        return Inertia::render('Patients/Edit', [
            'patient' => $this->detail($patient, $request->user()->estSoignant()),
            ...$this->options(),
        ]);
    }

    public function update(UpdatePatientRequest $request, Patient $patient)
    {
        $patient->update($request->validated());

        return redirect()->route('patients.show', $patient)->with('success', 'Patient mis à jour avec succès.');
    }

    public function destroy(Patient $patient)
    {
        $patient->delete();

        return redirect()->route('patients.index')->with('success', 'Patient supprimé avec succès.');
    }

    public function export()
    {
        return Excel::download(new PatientsExport, 'patients.xlsx');
    }

    // ─── Qualité des dossiers (administrateurs) ──────────────────────────────────

    public function qualite()
    {
        return Inertia::render('Patients/Qualite', [
            'doublons' => $this->service->doublons()->take(50)
                ->map(fn ($groupe) => $groupe->map(fn (Patient $p) => [...$this->resume($p, false), 'cree_le' => $p->created_at?->toDateString()])),
            'documents' => $this->service->documentsSansPatient(),
        ]);
    }

    public function fusionner(Request $request, Patient $patient)
    {
        $data = $request->validate(['doublon_id' => ['required', 'integer', Tenant::exists('patients')]]);

        $this->service->fusionner($patient, Patient::findOrFail($data['doublon_id']));

        return redirect()->back()->with('success', "Dossiers réunis dans {$patient->num_dossier}.");
    }

    public function relier(Request $request)
    {
        $data = $request->validate([
            'type' => 'required|in:facture,ordonnance',
            'id' => 'required|integer',
            'patient_id' => ['required', 'integer', Tenant::exists('patients')],
        ]);

        $document = ($data['type'] === 'facture' ? Facture::query() : Ordonnance::query())
            ->whereNull('patient_id')->findOrFail($data['id']);
        $document->update(['patient_id' => $data['patient_id']]);

        return redirect()->back()->with('success', 'Document relié au dossier du patient.');
    }

    private function filtrer(string $terme)
    {
        $terme = trim($terme);

        return Patient::query()->when($terme !== '', fn ($q) => $q->where(fn ($q) => $q
            ->whereLike('nom_pat', "%{$terme}%")
            ->orWhereLike('num_dossier', "%{$terme}%")
            ->orWhereLike('tel_pat', "%{$terme}%")));
    }

    private function resume(Patient $p, bool $soignant): array
    {
        return [
            'id' => $p->id,
            'num_dossier' => $p->num_dossier,
            'nom_pat' => $p->nom_pat,
            'age' => $p->ageTexte(),
            'age_pat' => $p->age_pat,
            'sexe' => $p->sexe,
            'tel_pat' => $p->tel_pat,
            ...($soignant ? ['allergies' => $p->allergies] : []),
        ];
    }

    private function detail(Patient $patient, bool $soignant): Patient
    {
        return $patient
            ->makeVisible($soignant ? Patient::CHAMPS_MEDICAUX : [])
            ->setAttribute('age_texte', $patient->ageTexte());
    }

    private function options(): array
    {
        return [
            'groupes_sanguins' => Patient::GROUPES_SANGUINS,
            'entreprises' => Entreprise::where('actif', true)->orderBy('nom_entrep')->get(['id', 'nom_entrep']),
        ];
    }
}
