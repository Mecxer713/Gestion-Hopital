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
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Modules\Admissions\Models\Visite;
use Modules\Admissions\Services\AdmissionService;
use Modules\Facturation\Services\CompteService;
use Modules\Patients\Models\Patient;

class VisiteController extends Controller
{
    public function __construct(private AdmissionService $admissions) {}

    public function index(Request $request)
    {
        $filtres = $request->validate(['search' => 'nullable|string|max:255', 'service' => 'nullable|integer', 'statut' => ['nullable', Rule::in([Visite::EN_COURS, Visite::TERMINEE, Visite::ANNULEE])]]);

        return Inertia::render('Admissions/Index', [
            'visites' => Visite::with('patient:id,nom_pat,num_dossier', 'service:id,nom', 'medecin:id,name')->latest('arrivee_le')->latest('id')
                ->where('statut', $filtres['statut'] ?? Visite::EN_COURS)
                ->when($filtres['service'] ?? null, fn ($q, $s) => $q->where('service_id', $s))
                ->when($filtres['search'] ?? null, fn ($q, $t) => $q->where(fn ($q) => $q->whereLike('numero', "%{$t}%")
                    ->orWhereHas('patient', fn ($q) => $q->where(fn ($q) => $q->whereLike('nom_pat', "%{$t}%")->orWhereLike('num_dossier', "%{$t}%")))))
                ->paginate(20)->withQueryString(),
            'filters' => $filtres,
            'services' => Service::choix(),
        ]);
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
            'issues' => Visite::ISSUES,
            ...$this->options(),
        ]);
    }

    /** Transfert interne : changer de service ou de médecin pendant la visite. */
    public function update(Request $request, Visite $visite)
    {
        if ($visite->statut !== Visite::EN_COURS) {
            return redirect()->back()->with('error', 'Cette visite est fermée.');
        }
        $visite->update($request->validate($this->regles()));

        return redirect()->back()->with('success', 'Visite mise à jour.');
    }

    public function sortie(Request $request, Visite $visite, CompteService $comptes)
    {
        $data = $request->validate(['issue' => ['required', Rule::in(Visite::ISSUES)]]);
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
            'types' => Visite::TYPES, 'modes' => Visite::MODES, 'services' => Service::choix(),
            'medecins' => User::duRole('Médecin')->map(fn (User $u) => ['value' => $u->id, 'label' => $u->name]),
        ];
    }

    private function regles(): array
    {
        return [
            'type' => ['required', Rule::in(Visite::TYPES)],
            'service_id' => ['nullable', 'integer', Tenant::exists('services')],
            'medecin_id' => ['nullable', 'integer', Tenant::exists('users', 'id', false)],
            'motif' => 'required|string|max:500',
            'mode_arrivee' => ['nullable', Rule::in(Visite::MODES)],
            'accompagnant' => 'nullable|string|max:255',
        ];
    }
}
