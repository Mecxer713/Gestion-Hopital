<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Http\Controllers;

use App\Models\Facture;
use App\Models\Patient;
use App\Services\FacturationService;
use App\Services\PaiementGoPayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use KongoConnect\Sdk\Facades\KongoConnect;
use KongoConnect\Sdk\Models\FiscalTransactionRequest;
use Mecxer713\GoPay\Exception\GoPayException;

class PaymentController extends Controller
{
    public function __construct(
        private FacturationService $facturation,
        private PaiementGoPayService $gopay,
    ) {}

    /**
     * Affiche la page de choix du mode de paiement.
     */
    public function checkout(Facture $facture)
    {
        if ($refus = $this->refuserSiNonPayable($facture)) {
            return $refus;
        }

        return Inertia::render('Factures/Checkout', [
            'facture'           => $facture,
            'default_telephone' => Patient::where('nom_pat', $facture->nom_patient)->value('tel_pat') ?? '',
            'devise'            => $this->facturation->devise($facture),
        ]);
    }

    /**
     * Traite le paiement selon la méthode choisie.
     */
    public function process(Request $request, Facture $facture)
    {
        $validated = $request->validate([
            'payment_method' => 'required|string|in:gopay,cash',
            'telephone'      => 'required_if:payment_method,gopay|nullable|string|max:20',
        ]);

        if ($refus = $this->refuserSiNonPayable($facture)) {
            return $refus;
        }

        // Un paiement mobile déjà lancé a pu aboutir entre-temps : ne pas encaisser deux fois.
        if ($this->gopay->estPayee($facture)) {
            return $this->confirmer($facture, '2', 'Le paiement GoPay de cette facture était déjà effectué.');
        }

        // La devise est celle de la facture : aucun taux de change n'existe dans
        // l'application, 100 USD ne doivent pas pouvoir être réglés par 100 CDF.
        $devise = $this->facturation->devise($facture);

        if ($validated['payment_method'] === 'cash') {
            return $this->confirmer($facture, 'CASH', 'Le paiement en espèces a été enregistré.');
        }

        try {
            $response = $this->gopay->initier($facture, $devise, $validated['telephone']);
        } catch (GoPayException $e) {
            Log::error('GoPay Init Error: ' . $e->getMessage());

            return redirect()->back()->with('error', 'Erreur de communication avec le service de paiement GoPay.');
        }

        if ($response->isSuccessful() && $response->url) {
            return Inertia::location($response->url);
        }

        return redirect()->back()->with('error', 'Erreur GoPay: ' . $response->message);
    }

    /**
     * Retour du portail GoPay. L'arrivée sur cette page ne prouve rien :
     * le statut est toujours vérifié auprès de GoPay.
     */
    public function success(Facture $facture)
    {
        if ($facture->statut === 'Payée') {
            return redirect()->route('factures.show', $facture->id)->with('success', 'Cette facture est payée.');
        }

        if (! $this->gopay->estPayee($facture)) {
            return redirect()->route('factures.show', $facture->id)
                ->with('warning', 'GoPay n\'a pas encore confirmé ce paiement. Vérifiez à nouveau dans quelques instants.');
        }

        return $this->confirmer($facture, '2', 'Le paiement a été effectué avec succès !');
    }

    /**
     * Callback d'annulation
     */
    public function cancel(Facture $facture)
    {
        return redirect()->route('factures.show', $facture->id)->with('error', 'Le paiement a été annulé.');
    }

    private function refuserSiNonPayable(Facture $facture)
    {
        if ($facture->statut === 'En attente') {
            return null;
        }

        return redirect()->route('factures.show', $facture->id)
            ->with('error', $facture->statut === 'Payée' ? 'Cette facture est déjà payée.' : 'Cette facture est annulée.');
    }

    private function confirmer(Facture $facture, string $mode, string $message)
    {
        // Une seule déclaration fiscale, même en cas de double clic.
        if ($this->facturation->marquerPayee($facture)) {
            $this->processKongoFiscal($facture, $mode);
        }

        return redirect()->route('factures.show', $facture->id)->with('success', $message);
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
