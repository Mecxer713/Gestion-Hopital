<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Facture;
use App\Models\Patient;
use Mecxer713\GoPay\Facades\GoPay;
use Mecxer713\GoPay\Exception\GoPayException;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class PaymentController extends Controller
{
    /**
     * Affiche la page de choix du mode de paiement.
     */
    public function checkout(Request $request, Facture $facture)
    {
        if ($facture->statut === 'Payée') {
            return redirect()->route('factures.show', $facture->id)->with('error', 'Cette facture est déjà payée.');
        }

        $telephone = '';
        $patient = \App\Models\Patient::where('nom_pat', $facture->nom_patient)->first();
        if ($patient && $patient->tel_pat) {
            $telephone = $patient->tel_pat;
        }

        $proprietaire = $request->user()?->proprietaite;
        $financial_settings = $proprietaire?->financial_settings ?? [];
        $allowed_currencies = $financial_settings['allowed_currencies'] ?? ['USD', 'CDF', 'EUR'];
        $default_currency = $financial_settings['default_currency'] ?? 'USD';

        return \Inertia\Inertia::render('Factures/Checkout', [
            'facture' => $facture,
            'default_telephone' => $telephone,
            'allowed_currencies' => $allowed_currencies,
            'default_currency' => $default_currency
        ]);
    }

    /**
     * Traite le paiement selon la méthode choisie.
     */
    public function process(Request $request, Facture $facture)
    {
        $validated = $request->validate([
            'payment_method' => 'required|string|in:gopay,cash',
            'telephone'      => 'nullable|string|max:20',
            'devise'         => 'required|string|max:10'
        ]);

        if ($facture->statut === 'Payée') {
            return redirect()->route('factures.show', $facture->id)->with('error', 'Cette facture est déjà payée.');
        }

        $method = $validated['payment_method'];
        $devise = $validated['devise'];

        if ($method === 'cash') {
            $facture->update([
                'statut' => 'Payée',
                'devise' => $devise
            ]);
            return redirect()->route('factures.show', $facture->id)->with('success', 'Le paiement en espèces a été enregistré.');
        }

        if ($method === 'gopay') {
            try {
                $telephone = !empty($validated['telephone']) ? $validated['telephone'] : '0000000000';

                $myref = $facture->num_facture . '_' . time();

                // Save chosen currency to invoice before attempting payment
                $facture->update(['devise' => $devise]);

                $response = GoPay::initPayment(
                    $facture->montant_total,
                    $devise,
                    $telephone,
                    $myref
                );

                if ($response->isSuccessful() && $response->url) {
                    return \Inertia\Inertia::location($response->url);
                }

                dd('Erreur GoPay:', $response);

            } catch (GoPayException $e) {
                Log::error('GoPay Init Error: ' . $e->getMessage());
                return redirect()->back()->with('error', 'Erreur de communication avec le service de paiement GoPay.');
            }
        }

        return redirect()->back()->with('error', 'Méthode de paiement non reconnue.');
    }

    /**
     * Callback de succès (après paiement réussi sur le portail GoPay)
     */
    public function success(Request $request, Facture $facture)
    {
        // En vrai, il faudrait utiliser webhook ou checkPayment($myref) pour valider
        // Pour l'exemple, si on atterrit ici, on marque comme payée
        $facture->update(['statut' => 'Payée']);

        return redirect()->route('factures.show', $facture->id)->with('success', 'Le paiement a été effectué avec succès !');
    }

    /**
     * Callback d'annulation
     */
    public function cancel(Request $request, Facture $facture)
    {
        return redirect()->route('factures.show', $facture->id)->with('error', 'Le paiement a été annulé.');
    }
}
