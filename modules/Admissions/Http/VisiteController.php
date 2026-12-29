<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Admissions\Http;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\User;
use App\Support\Listes;
use App\Support\Tableau;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Admissions\Models\Visite;
use Modules\Admissions\Services\AdmissionService;
use Modules\Facturation\Services\CompteService;
use Modules\Patients\Models\Patient;

class VisiteController extends Controller
{
    public function __construct(private AdmissionService $admissions) {}

    public function index()
    {
        return Tableau::de(Visite::with('patient:id,nom_pat,num_dossier', 'service:id,nom', 'medecin:id,name')->latest('arrivee_le')->latest('id'), 'ADMISSIONS')
            ->chercher('Patient, dossier ou visite', 'numero', 'patient.nom_pat', 'patient.num_dossier')
            ->choix('statut', 'Statut', [Visite::EN_COURS, Visite::TERMINEE, Visite::ANNULEE], defaut: Visite::EN_COURS)
            ->choix('type', 'Type', Listes::toutes('admissions.types'))
            ->choix('service', 'Service', Service::choix(), 'service_id')
            ->dates('arrivee_le', 'Arrivée')
            ->excel('admissions', [
                'Visite' => 'numero', 'Arrivée' => 'arrivee_le', 'Dossier' => 'patient.num_dossier', 'Patient' => 'patient.nom_pat', 'Type' => 'type', 'Service' => 'service.nom',
                'Médecin' => 'medecin.name', 'Motif' => 'motif', 'Mode d\'arrivée' => 'mode_arrivee', 'Statut' => 'statut', 'Sortie' => 'sortie_le', 'Issue' => 'issue',
            ])
            ->rendre('Admissions/Index', 'visites', par: 20);
    }

    public function create(Request $request)
    {
        $patient = $request->filled('patient') ? Patient::find($request->integer('patient')) : null;

        return Inertia::render('Admissions/Create', [
            'patient' => $patient?->only(['id', 'nom_pat', 'num_dossier', 'tel_pat']),
            ...$this->options(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['patient_id' => ['required', 'integer', Tenant::exists('patients')], ...$this->regles()]);
        $visite = $this->admissions->admettre(Patient::findOrFail($data['patient_id']), collect($data)->except('patient_id')->all());

        return redirect()->route('admissions.show', $visite)->with('success', "Visite {$visite->numero} ouverte. Le compte du patient est ouvert.");
    }

    public function show(Visite $visite, CompteService $comptes)
    {
        $compte = $comptes->de($visite);

        return Inertia::render('Admissions/Show', [
            'visite' => $visite->load('patient:id,nom_pat,num_dossier', 'service:id,nom', 'medecin:id,name'),
            'compte' => $compte ? ['numero' => $compte->numero, 'en_attente' => $compte->actes()->aFacturer()->count()] : null,
            'issues' => Listes::valeurs('admissions.issues'),
            ...$this->options(),
        ]);
    }

    /** Transfert interne : changer de service ou de médecin pendant la visite. */
    public function update(Request $request, Visite $visite)
    {
        if ($visite->statut !== Visite::EN_COURS) {
            return redirect()->back()->with('error', 'Cette visite est fermée.');
        }
        $visite->update($request->validate($this->regles($visite)));

        return redirect()->back()->with('success', 'Visite mise à jour.');
    }

    public function sortie(Request $request, Visite $visite, CompteService $comptes)
    {
        $data = $request->validate(['issue' => ['required', Listes::regle('admissions.issues')]]);
        $this->admissions->clore($visite, Visite::TERMINEE, $data['issue']);
        $reste = $comptes->de($visite)?->actes()->aFacturer()->count() ?? 0;

        return $reste
            ? redirect()->back()->with('warning', "Sortie enregistrée. {$reste} acte(s) du compte restent à facturer.")
            : redirect()->back()->with('success', 'Sortie enregistrée, compte fermé.');
    }

    public function annuler(Visite $visite)
    {
        $this->admissions->clore($visite, Visite::ANNULEE);

        return redirect()->route('admissions.index')->with('success', "Visite {$visite->numero} annulée.");
    }

    private function options(): array
    {
        return [
            'types' => Listes::valeurs('admissions.types'), 'modes' => Listes::valeurs('admissions.modes'), 'services' => Service::choix(),
            'medecins' => User::duRole('Médecin')->map(fn (User $u) => ['value' => $u->id, 'label' => $u->name]),
        ];
    }

    private function regles(?Visite $visite = null): array
    {
        return [
            'type' => ['required', Listes::regle('admissions.types', $visite?->type)],
            'service_id' => ['nullable', 'integer', Tenant::exists('services')],
            'medecin_id' => ['nullable', 'integer', Tenant::exists('users', 'id', false)],
            'motif' => 'required|string|max:500',
            'mode_arrivee' => ['nullable', Listes::regle('admissions.modes', $visite?->mode_arrivee)],
            'accompagnant' => 'nullable|string|max:255',
        ];
    }
}
