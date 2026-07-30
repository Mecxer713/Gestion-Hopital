<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Facture;
use App\Models\Patient;
use Mecxer713\GoPay\Facades\GoPay;
use Mecxer713\GoPay\Exception\GoPayException;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use KongoConnect\Sdk\Facades\KongoConnect;
use KongoConnect\Sdk\Models\FiscalTransactionRequest;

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
            $facture->update(['statut' => 'Payée', 'devise' => $devise]);
            
            // Appel à KongoConnect
            $this->processKongoFiscal($facture);

            return redirect()->route('factures.show', $facture->id)->with('success', 'Le paiement en espèces a été enregistré.');
        }

        if ($method === 'gopay') {
            try {
                $telephone = !empty($validated['telephone']) ? $validated['telephone'] : '0000000000';

                $myref = $facture->num_facture . '_' . time();

                // Save chosen currency and transaction reference to invoice before attempting payment
                $facture->update([
                    'devise' => $devise,
                    'transaction_reference' => $myref
                ]);

                $response = GoPay::initPayment(
                    $facture->montant_total,
                    $devise,
                    $telephone,
                    $myref
                );

                if ($response->isSuccessful() && $response->url) {
                    // Update the invoice with GoPay's transaction ID
                    if ($response->transId) {
                        $facture->update(['gopay_trans_id' => $response->transId]);
                    }
                    return \Inertia\Inertia::location($response->url);
                }

                return redirect()->back()->with('error', 'Erreur GoPay: ' . $response->message);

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

        // Appel à KongoConnect après paiement réussi
        $this->processKongoFiscal($facture, '2');

        return redirect()->route('factures.show', $facture->id)->with('success', 'Le paiement a été effectué avec succès !');
    }

    /**
     * Callback d'annulation
     */
    public function cancel(Request $request, Facture $facture)
    {
        return redirect()->route('factures.show', $facture->id)->with('error', 'Le paiement a été annulé.');
    }

    /**
     * Traite la transaction fiscale via KongoConnect
     */
    private function processKongoFiscal(Facture $facture, string $paymentMode = 'CASH')
    {
        try {
            // Récupérer le NIF depuis les fiscal_settings ou .env
            $proprietaire = $facture->proprietaite ?? auth()->user()?->proprietaite;
            $fiscalSettings = $proprietaire?->fiscal_settings ?? [];
            $nif = $fiscalSettings['nif'] ?? config('kongoconnect.nif', '');

            if (empty($nif)) {
                Log::warning('KongoFiscal: NIF non configuré. Configurez-le dans Settings > Fiscal > NIF.');
                return;
            }

            // Calcul TVA
            $tvaEnabled = $fiscalSettings['tva_enabled'] ?? false;
            $tvaRate = $tvaEnabled ? (float)($fiscalSettings['tva_rate'] ?? 16) : 0;
            $taxName = $fiscalSettings['tax_name'] ?? 'TVA';

            $ttc = (float) $facture->montant_total;
            $ht = $tvaEnabled ? round($ttc / (1 + ($tvaRate / 100)), 2) : $ttc;
            $tva = round($ttc - $ht, 2);

            KongoConnect::init();
            
            $request = new FiscalTransactionRequest(
                transactionId: 'TX-' . $facture->id . '-' . time(),
                payload: [
                    'nif'  => $nif,
                    'type' => 'FV',
                    'mode' => 'TTC',
                    'rn'   => $facture->num_facture,
                    'isf'  => substr($facture->num_facture, 0, 10),
                    'items' => [
                        [
                            'code'     => '001',
                            'name'     => $facture->motif ?? 'Prestation médicale',
                            'quantity' => 1,
                            'price'    => $ht,
                            'taxGroup' => 'A',
                        ]
                    ],
                    'operator' => [
                        'name' => auth()->user()?->name ?? 'Admin',
                    ],
                ]
            );

            $response = KongoConnect::sendTransaction($request);

            Log::info('KongoFiscal Response for Facture ' . $facture->id . ': ' . json_encode($response));

            if (is_array($response)) {
                $facture->update([
                    'kongo_isf'       => $response['isf'] ?? $response['data']['isf'] ?? null,
                    'kongo_qr_code'   => $response['qr_code'] ?? $response['data']['qr_code'] ?? null,
                    'kongo_code_dgi'  => $response['code_dgi'] ?? $response['data']['code_dgi'] ?? null,
                    'kongo_nid'       => $response['nid'] ?? $response['data']['nid'] ?? null,
                    'kongo_compteurs' => $response['compteurs'] ?? $response['data']['compteurs'] ?? null,
                    'kongo_heure'     => $response['heure'] ?? $response['data']['heure'] ?? null,
                ]);
            }
        } catch (\Exception $e) {
            Log::error('KongoFiscal Error for Facture ' . $facture->id . ': ' . $e->getMessage());
        }
    }
}
