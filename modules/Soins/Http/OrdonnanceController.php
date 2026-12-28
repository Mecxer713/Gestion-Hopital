<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Soins\Http;

use App\Http\Controllers\Controller;
use App\Support\Devise;
use App\Support\Tenant;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Patients\Models\Patient;
use Modules\Soins\Http\Requests\OrdonnanceRequest;
use Modules\Soins\Models\Ordonnance;
use Modules\Soins\Services\OrdonnanceService;
use Modules\Stock\Models\Produit;

class OrdonnanceController extends Controller
{
    public function __construct(private OrdonnanceService $service) {}

    public function index(Request $request)
    {
        $terme = trim((string) $request->input('search'));

        return Inertia::render('Ordonnances/Index', [
            'ordonnances' => Ordonnance::latest()
                ->when($terme !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->whereLike('num_ordonnance', "%{$terme}%")
                    ->orWhereLike('nom_malade', "%{$terme}%")
                    ->orWhereLike('nom_medecin', "%{$terme}%")))
                ->paginate(10)->withQueryString(),
            'devise' => Devise::parDefaut(Tenant::current()),
            'filters' => $request->only('search'),
        ]);
    }

    public function create(Request $request)
    {
        $patient = $request->filled('patient') ? Patient::find($request->integer('patient')) : null;
        $user = $request->user();

        return Inertia::render('Ordonnances/Create', [
            'produits' => $this->produits(),
            'patient' => $patient ? $this->choixPatient($patient) : null,
            'medecin' => $user->hasRole('Médecin') ? $user->name : '',
        ]);
    }

    public function store(OrdonnanceRequest $request)
    {
        $data = $request->validated();
        $ordonnance = $this->service->creer($data, $data['lignes'], $request->boolean('allergie_confirmee'), Tenant::id(), $request->user());
        if ($request->boolean('valider') && $request->user()->can('ORDONNANCES:VALIDATE')) {
            $this->service->signer($ordonnance, $request->user());
        }

        return redirect()->route('ordonnances.index')->with('success', "Ordonnance {$ordonnance->num_ordonnance} créée avec succès.");
    }

    public function edit(Ordonnance $ordonnance)
    {
        if ($verrou = $ordonnance->verrou()) {
            return redirect()->route('ordonnances.index')->with('error', $verrou);
        }

        return Inertia::render('Ordonnances/Edit', [
            'ordonnance' => $ordonnance->load('lignes'),
            'produits' => $this->produits(),
            'patient' => $ordonnance->patient ? $this->choixPatient($ordonnance->patient) : null,
        ]);
    }

    public function update(OrdonnanceRequest $request, Ordonnance $ordonnance)
    {
        $data = $request->validated();
        $ordonnance = $this->service->modifier($ordonnance, $data, $data['lignes'], $request->boolean('allergie_confirmee'));
        if ($request->boolean('valider') && $request->user()->can('ORDONNANCES:VALIDATE')) {
            $this->service->signer($ordonnance, $request->user());
        }

        return redirect()->route('ordonnances.index')->with('success', 'Ordonnance mise à jour avec succès.');
    }

    /** Signée, l'ordonnance arrive à la pharmacie et ne change plus. */
    public function valider(Request $request, Ordonnance $ordonnance)
    {
        $this->service->signer($ordonnance, $request->user());

        return redirect()->back()->with('success', "Ordonnance {$ordonnance->num_ordonnance} validée et transmise à la pharmacie.");
    }

    public function destroy(Ordonnance $ordonnance)
    {
        $this->service->exigerModifiable($ordonnance);
        $ordonnance->delete();

        return redirect()->route('ordonnances.index')->with('success', 'Ordonnance supprimée avec succès.');
    }

    public function generatePdf(Ordonnance $ordonnance)
    {
        return Pdf::loadView('soins::ordonnance', [
            'ordonnance' => $ordonnance,
            'hopital'    => $ordonnance->proprietaite,
            // Évite « Dr. Dr. Dupont » quand le titre est déjà saisi.
            'medecin'    => preg_match('/^dr\b/i', $ordonnance->nom_medecin) ? $ordonnance->nom_medecin : 'Dr. ' . $ordonnance->nom_medecin,
        ])->stream('ordonnance-' . $ordonnance->num_ordonnance . '.pdf');
    }

    private function produits()
    {
        return Produit::withSum(['lots as disponible' => fn ($q) => $q->disponibles()->reorder()], 'quantite')
            ->orderBy('designation_prod')->get(['id', 'designation_prod', 'unite_mesure']);
    }

    private function choixPatient(Patient $patient): array
    {
        return [...$patient->only(['id', 'num_dossier', 'nom_pat', 'tel_pat', 'allergies']), 'age' => $patient->ageTexte()];
    }
}
