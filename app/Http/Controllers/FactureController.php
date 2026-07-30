<?php

namespace App\Http\Controllers;
use App\Models\Facture;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Services\FacturationService;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\FacturesExport;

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
                $q->where('num_facture', 'like', "%{$search}%")
                  ->orWhere('nom_patient', 'like', "%{$search}%")
                  ->orWhere('motif', 'like', "%{$search}%");
            });
        }

        $factures = $query->paginate(10)->withQueryString();

        return Inertia::render('Factures/Index', [
            'factures' => $factures,
            'filters'  => $request->only(['search'])
        ]);
    }

    public function create()
    {
        // On récupère les fiches pour faciliter la sélection du patient
        $fiches = \App\Models\Fiche::latest()->get(['id', 'numF', 'nomComplet']);

        return Inertia::render('Factures/Create', [
            'fiches' => $fiches
        ]);
    }

    public function show(Request $request, Facture $facture)
    {
        $proprietaire = $request->user()?->proprietaite;
        
        return Inertia::render('Factures/Show', [
            'facture' => $facture,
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
            'num_facture' => 'required|string|unique:factures',
            'date_facture' => 'required|date',
            'nom_patient' => 'required|string',
            'motif' => 'required|string',
            'montant_total' => 'required|numeric',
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
            'num_facture' => 'required|string|unique:factures,num_facture,' . $facture->id,
            'date_facture' => 'required|date',
            'nom_patient' => 'required|string',
            'motif' => 'required|string',
            'montant_total' => 'required|numeric',
            'statut' => 'required|string|in:En attente,Payée,Annulée',
        ]);

        $this->facturationService->updateFacture($facture, $validated);

        return redirect()->route('factures.index')->with('success', 'Facture mise à jour avec succès.');
    }

    public function destroy(Facture $facture)
    {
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
