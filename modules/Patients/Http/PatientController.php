<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Patients\Http;

use App\Droits\Droits;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Extensions;
use App\Support\ChampsLibres;
use App\Support\Tableau;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Patients\Exports\PatientsExport;
use Modules\Patients\Http\Requests\StorePatientRequest;
use Modules\Patients\Http\Requests\UpdatePatientRequest;
use Modules\Patients\Models\Entreprise;
use Modules\Patients\Models\Patient;
use Modules\Patients\Services\PatientService;

class PatientController extends Controller
{
    public function __construct(private PatientService $service) {}

    public function index()
    {
        return Tableau::de(Patient::latest()->latest('id'), 'PATIENTS')
            ->chercher('Nom, dossier, téléphone ou identité de santé', 'nom_pat', 'num_dossier', 'ins', 'tel_pat')
            ->choix('type', 'Catégorie', ['Privé', 'Abonné'], 'type_pat')
            ->choix('sexe', 'Sexe', ['M' => 'Masculin', 'F' => 'Féminin'])
            ->dates('created_at', 'Inscrit')
            ->excel('patients', PatientsExport::colonnes())
            ->importer('patients')
            ->rendre('Patients/Index', 'patients');
    }

    /** Recherche rapide utilisée par les formulaires (facture, ordonnance...). */
    public function recherche(Request $request)
    {
        $soignant = $request->user()->can('ANTECEDENTS:READ');

        return $this->filtrer((string) $request->input('q'))
            ->with('societe')->orderBy('nom_pat')->limit(15)->get()
            ->map(fn (Patient $p) => [...$this->resume($p, $soignant), ...array_merge(...array_values(Extensions::appeler('patient.resume', $p)), ...[[]])]);
    }

    /** Dossier complet : chaque rôle n'y voit que ce que ses modules lui montrent déjà. */
    public function show(Request $request, Patient $patient)
    {
        $user = $request->user();
        $soignant = $user->can('ANTECEDENTS:READ');

        return Inertia::render('Patients/Show', [
            'patient' => $this->detail($patient, $soignant),
            'soignant' => $soignant,
            'complement' => ChampsLibres::afficher(StorePatientRequest::champs(), $patient->complement),
            'dossier' => collect(Extensions::appeler('patient.dossier', $patient, $user))->sortBy('ordre')->map(fn (array $s, string $cle) => ['cle' => $cle, ...$s, ...$this->ouvrables($s, $user)])->values(),
            'avis' => array_values(Extensions::appeler('patient.avis', $patient, $user)),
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
            'patient' => $this->detail($patient, $request->user()->can('ANTECEDENTS:READ')),
            ...$this->options(),
        ]);
    }

    public function update(UpdatePatientRequest $request, Patient $patient)
    {
        $data = $request->validated();
        if (isset($data['complement'])) {
            $data['complement'] += $patient->complement ?? []; // un champ retiré du modèle garde sa réponse
        }
        $patient->update($data);

        return redirect()->route('patients.show', $patient)->with('success', 'Patient mis à jour avec succès.');
    }

    /** Partie médicale de la fiche, pour les soignants qui ne modifient pas l'identité. */
    public function antecedents(Request $request, Patient $patient)
    {
        $patient->update($request->validate(StorePatientRequest::reglesMedicales()));

        return redirect()->back()->with('success', 'Informations médicales enregistrées.');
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
            'type' => ['required', Rule::in(array_keys(Extensions::appeler('patient.documents')))],
            'id' => 'required|integer',
            'patient_id' => ['required', 'integer', Tenant::exists('patients')],
        ]);

        $this->service->relier($data['type'], $data['id'], Patient::findOrFail($data['patient_id']));

        return redirect()->back()->with('success', 'Document relié au dossier du patient.');
    }

    private function filtrer(string $terme)
    {
        $terme = trim($terme);

        return Patient::query()->when($terme !== '', fn ($q) => $q->where(fn ($q) => $q
            ->whereLike('nom_pat', "%{$terme}%")
            ->orWhereLike('num_dossier', "%{$terme}%")
            ->orWhereLike('ins', "%{$terme}%")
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

    /** Retire d'une rubrique l'action et les liens que cette personne ne peut pas ouvrir. */
    private function ouvrables(array $rubrique, User $user): array
    {
        $droits = app(Droits::class);

        return [
            'action' => $droits->ouvre($user, $rubrique['action']['url'] ?? null) ? $rubrique['action'] : null,
            'lignes' => collect($rubrique['lignes'])->map(fn ($l) => isset($l['lien']['url']) && ! $droits->ouvre($user, $l['lien']['url']) ? [...$l, 'lien' => ['texte' => $l['lien']['texte'], 'url' => null]] : $l)->values(),
        ];
    }

    private function options(): array
    {
        return [
            'groupes_sanguins' => Patient::GROUPES_SANGUINS,
            'champs' => StorePatientRequest::champs(),
            'entreprises' => Entreprise::where('actif', true)->orderBy('nom_entrep')->get(['id', 'nom_entrep']),
        ];
    }
}
