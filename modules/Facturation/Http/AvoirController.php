<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Http;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Facturation\Models\Facture;
use Modules\Facturation\Models\Paiement;
use Modules\Facturation\Services\FacturationService;

class AvoirController extends Controller
{
    public function __construct(private FacturationService $facturation) {}

    public function store(Request $request, Facture $facture)
    {
        $data = $request->validate(['motif' => 'required|string|max:255']);
        $avoir = $this->facturation->crediter($facture, $data['motif']);

        return redirect()->route('factures.show', $avoir)->with('success', "Avoir {$avoir->num_facture} établi.");
    }

    public function rembourser(Request $request, Facture $facture)
    {
        $data = $request->validate([
            'mode' => 'required|in:Espèces,Virement,GoPay',
            'reference' => 'required_unless:mode,Espèces|nullable|string|max:100',
        ]);
        $reference = $data['mode'] === Paiement::ESPECES ? null : "RMB:{$facture->proprietaite_id}:{$data['reference']}";
        if ($reference && Paiement::where('reference', $reference)->exists()) {
            return redirect()->back()->withErrors(['reference' => 'Cette référence est déjà enregistrée.']);
        }
        $this->facturation->rembourser($facture, $data['mode'], $request->user(), $reference);

        return redirect()->back()->with('success', 'Remboursement enregistré.');
    }
}
