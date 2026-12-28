<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Http\Controllers;
use App\Models\Facture;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Services\FacturationService;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\FacturesExport;
use App\Support\Tenant;
use Illuminate\Validation\Rule;

class FactureController extends Controller
{
    protected FacturationService $facturationService;

    public function __construct(FacturationService $facturationService)
    {
        $this->facturationService = $facturationService;
    }
    public function index(Request $request)
    {
        $query = Facture::latest();

        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereLike('num_facture', "%{$search}%")
                  ->orWhereLike('nom_patient', "%{$search}%")
                  ->orWhereLike('motif', "%{$search}%");
            });
        }

        $factures = $query->paginate(10)->withQueryString();

        return Inertia::render('Factures/Index', [
            'factures' => $factures,
            'devise_defaut' => $this->facturationService->deviseParDefaut(Tenant::current()),
            'filters'  => $request->only(['search'])
        ]);
    }

    public function create()
    {
        // On récupère les fiches pour faciliter la sélection du patient
        $fiches = \App\Models\Fiche::latest()->get(['id', 'numF', 'nomComplet']);

        return Inertia::render('Factures/Create', [
            'devises' => $this->facturationService->devisesAutorisees(Tenant::current()),
            'fiches' => $fiches
        ]);
    }

    public function show(Request $request, Facture $facture)
    {
        $proprietaire = $facture->proprietaite;
        
        return Inertia::render('Factures/Show', [
            'facture' => $facture,
            'hopital' => $proprietaire?->only(['nom_firme', 'slogan', 'adresse', 'ville', 'telephone', 'email']),
            'settings' => [
                'financial' => $proprietaire?->financial_settings ?? [],
                'fiscal' => $proprietaire?->fiscal_settings ?? [],
                'document' => $proprietaire?->document_settings ?? []
            ]
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'num_facture' => ['required', 'string', Tenant::unique('factures', 'num_facture')],
            'date_facture' => 'required|date',
            'nom_patient' => 'required|string',
            'motif' => 'required|string',
            'montant_total' => 'required|numeric|min:0.01|max:99999999.99',
            'devise' => ['required', Rule::in($this->facturationService->devisesAutorisees(Tenant::current()))],
            'statut' => 'required|string|in:En attente,Payée,Annulée',
        ]);

        $facture = $this->facturationService->createFacture($validated);

        if ($facture->statut === 'En attente') {
            return redirect()->route('factures.checkout', $facture->id);
        }

        return redirect()->route('factures.index')->with('success', 'Facture créée avec succès.');
    }

    public function edit(Facture $facture)
    {
        if ($facture->statut === 'Payée') {
            return redirect()->route('factures.show', $facture->id)
                ->with('error', 'Cette facture est déjà payée et ne peut plus être modifiée.');
        }

        $fiches = \App\Models\Fiche::latest()->get(['id', 'numF', 'nomComplet']);

        return Inertia::render('Factures/Edit', [
            'devises' => $this->facturationService->devisesAutorisees(Tenant::current()),
            'facture' => $facture,
            'fiches' => $fiches
        ]);
    }

    public function update(Request $request, Facture $facture)
    {
        if ($facture->statut === 'Payée') {
            return redirect()->route('factures.show', $facture->id)
                ->with('error', 'Cette facture est déjà payée et ne peut plus être modifiée.');
        }

        $validated = $request->validate([
            'num_facture' => ['required', 'string', Tenant::unique('factures', 'num_facture')->ignore($facture)],
            'date_facture' => 'required|date',
            'nom_patient' => 'required|string',
            'motif' => 'required|string',
            'montant_total' => 'required|numeric|min:0.01|max:99999999.99',
            'devise' => ['required', Rule::in($this->facturationService->devisesAutorisees(Tenant::current()))],
            'statut' => 'required|string|in:En attente,Payée,Annulée',
        ]);

        $this->facturationService->updateFacture($facture, $validated);

        return redirect()->route('factures.index')->with('success', 'Facture mise à jour avec succès.');
    }

    public function destroy(Facture $facture)
    {
        if ($facture->statut === 'Payée') {
            return redirect()->route('factures.index')
                ->with('error', 'Une facture payée ne peut pas être supprimée.');
        }

        $this->facturationService->deleteFacture($facture);
        return redirect()->route('factures.index')->with('success', 'Facture supprimée avec succès.');
    }

    public function generatePdf(Facture $facture)
    {
        $pdfData = $this->facturationService->preparePdfData($facture);

        $pdf = Pdf::loadView('pdf.facture', $pdfData);

        return $pdf->download('facture-' . $facture->num_facture . '.pdf');
    }

    public function export()
    {
        return Excel::download(new FacturesExport, 'factures.xlsx');
    }
}
