<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Http;

use App\Http\Controllers\Controller;
use App\Support\Devise;
use App\Support\Tenant;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Facturation\Exports\FacturesExport;
use Modules\Facturation\Http\Requests\FactureRequest;
use Modules\Facturation\Models\Facture;
use Modules\Facturation\Models\Tarif;
use Modules\Facturation\Services\DeclarationFiscaleService;
use Modules\Facturation\Services\FacturationService;
use Modules\Facturation\Services\PayeurService;
use Modules\Patients\Models\Patient;

class FactureController extends Controller
{
    public function __construct(private FacturationService $facturation) {}

    public function index(Request $request)
    {
        $filtres = $request->validate([
            'search' => 'nullable|string|max:255',
            'statut' => 'nullable|in:En attente,Partielle,Payée,Annulée,Créditée,À rembourser,Remboursée',
        ]);

        $factures = Facture::latest()->latest('id')
            ->when($filtres['statut'] ?? null, fn ($q, $statut) => $q->where('statut', $statut))
            ->when($filtres['search'] ?? null, fn ($q, $terme) => $q->where(fn ($q) => $q
                ->whereLike('num_facture', "%{$terme}%")
                ->orWhereLike('nom_patient', "%{$terme}%")
                ->orWhereLike('motif', "%{$terme}%")))
            ->paginate(10)->withQueryString();

        return Inertia::render('Factures/Index', [
            'factures' => $factures,
            'devise_defaut' => Devise::parDefaut(Tenant::current()),
            'filters' => $filtres,
        ]);
    }

    public function create(Request $request)
    {
        $patient = $request->filled('patient') ? Patient::with('societe')->find($request->integer('patient')) : null;

        return Inertia::render('Factures/Create', [
            ...$this->options(),
            'patient' => $patient ? $this->choixPatient($patient) : null,
        ]);
    }

    public function store(FactureRequest $request)
    {
        $data = $request->validated();
        $facture = $this->facturation->creer($data, $data['lignes'], Tenant::id(), $request->boolean('convention', true));

        return $facture->estPayable()
            ? redirect()->route('factures.checkout', $facture)
            : redirect()->route('factures.show', $facture)->with('success', 'Facture créée, entièrement prise en charge.');
    }

    public function show(Request $request, Facture $facture, DeclarationFiscaleService $fiscal)
    {
        $hopital = $facture->proprietaite;
        $facture->load('lignes', 'payeurs.entreprise:id,nom_entrep', 'avoir:id,num_facture,avoir_de_id', 'origine:id,num_facture,montant_paye', 'paiements.user:id,name', 'patient:id,nom_pat,num_dossier');

        return Inertia::render('Factures/Show', [
            'facture' => $facture,
            'devise' => $this->facturation->devise($facture),
            'taxes' => $fiscal->taxes($facture),
            'releve' => $facture->estRelevee(),
            'modifiable' => $facture->estModifiable(),
            'remise' => (float) $facture->remise_taux > 0 ? round($facture->lignes->sum(fn ($l) => (float) $l->quantite * (float) ($l->prix_brut ?? $l->prix_unitaire)) - (float) $facture->montant_total, 2) : 0,
            'gopay_en_attente' => $facture->transactionsGoPay()->whereNull('confirmee_le')->exists(),
            'hopital' => $hopital?->only(['nom_firme', 'slogan', 'adresse', 'ville', 'telephone', 'email']),
            'documents' => $hopital?->document_settings ?? [],
        ]);
    }

    public function edit(Facture $facture)
    {
        if (! $facture->estModifiable()) {
            return redirect()->route('factures.show', $facture)
                ->with('error', 'Cette facture a déjà un paiement et ne peut plus être modifiée.');
        }

        return Inertia::render('Factures/Edit', [
            ...$this->options(),
            'facture' => $facture->load('lignes'),
            'patient' => $facture->patient ? $this->choixPatient($facture->patient) : null,
        ]);
    }

    public function update(FactureRequest $request, Facture $facture)
    {
        $data = $request->validated();
        $this->facturation->modifier($facture, $data, $data['lignes'], $request->boolean('convention', true));

        return redirect()->route('factures.show', $facture)->with('success', 'Facture mise à jour avec succès.');
    }

    /** Une facture ne se supprime pas : elle s'annule et garde son numéro. */
    public function annuler(Facture $facture)
    {
        $this->facturation->annuler($facture);

        return redirect()->back()->with('success', "Facture {$facture->num_facture} annulée.");
    }

    public function remise(Request $request, Facture $facture)
    {
        $data = $request->validate(['taux' => 'required|numeric|min:0|max:100', 'motif' => 'required_unless:taux,0|nullable|string|max:255']);
        $this->facturation->remettre($facture, (float) $data['taux'], $data['motif'] ?? null, $request->user());

        return redirect()->back()->with('success', (float) $data['taux'] > 0 ? 'Remise appliquée.' : 'Remise retirée.');
    }

    public function generatePdf(Facture $facture)
    {
        return Pdf::loadView('facturation::facture', $this->facturation->preparePdfData($facture))
            ->download('facture-' . $facture->num_facture . '.pdf');
    }

    public function export()
    {
        return Excel::download(new FacturesExport, 'factures.xlsx');
    }

    private function options(): array
    {
        return [
            'devises' => Devise::autorisees(Tenant::current()),
            'tarifs' => Tarif::where('actif', true)->orderBy('categorie')->orderBy('libelle')->with('programme:id,nom_entrep')->get(['id', 'libelle', 'categorie', 'prix', 'devise', 'programme_id']),
            'categories' => Tarif::CATEGORIES,
        ];
    }

    private function choixPatient(Patient $patient): array
    {
        return [
            ...$patient->only(['id', 'num_dossier', 'nom_pat', 'tel_pat']),
            'age' => $patient->ageTexte(),
            'payeurs' => app(PayeurService::class)->pour($patient),
        ];
    }
}
