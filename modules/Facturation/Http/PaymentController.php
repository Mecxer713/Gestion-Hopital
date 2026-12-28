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
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Mecxer713\GoPay\Exception\GoPayException;
use Modules\Facturation\Models\Facture;
use Modules\Facturation\Models\Paiement;
use Modules\Facturation\Services\CaisseService;
use Modules\Facturation\Services\ChangeService;
use Modules\Facturation\Services\FacturationService;
use Modules\Facturation\Services\PaiementGoPayService;

class PaymentController extends Controller
{
    private const MODES = ['cash' => Paiement::ESPECES, 'transfer' => Paiement::VIREMENT];

    public function __construct(
        private FacturationService $facturation,
        private PaiementGoPayService $gopay,
        private CaisseService $caisse,
        private ChangeService $change,
    ) {}

    /** Page d'encaissement : montant libre jusqu'au solde. */
    public function checkout(Request $request, Facture $facture)
    {
        if ($refus = $this->refuserSiNonPayable($facture)) {
            return $refus;
        }

        return Inertia::render('Factures/Checkout', [
            'facture' => $facture,
            'default_telephone' => $facture->patient?->tel_pat ?? '',
            'devise' => $this->facturation->devise($facture),
            'equivalents' => $this->equivalents($facture),
            'caisse_ouverte' => (bool) $this->caisse->courante($request->user()),
        ]);
    }

    public function process(Request $request, Facture $facture)
    {
        $validated = $request->validate([
            'payment_method' => 'required|string|in:gopay,cash,transfer',
            'montant' => 'nullable|numeric|min:0.01', // dans la devise reçue
            'devise_recue' => ['nullable', Rule::in(Devise::autorisees($facture->proprietaite))],
            'telephone' => 'required_if:payment_method,gopay|nullable|string|max:20',
            'reference' => 'required_if:payment_method,transfer|nullable|string|max:100',
        ]);

        // Un paiement mobile déjà lancé a pu aboutir entre-temps : ne pas encaisser deux fois.
        if ($this->gopay->synchroniser($facture, $request->user())) {
            return redirect()->route('factures.show', $facture)
                ->with('success', 'Un paiement GoPay de cette facture était déjà effectué. Il vient d\'être enregistré.');
        }
        if ($refus = $this->refuserSiNonPayable($facture)) {
            return $refus;
        }

        $montant = round((float) ($validated['montant'] ?? $facture->solde), 2);

        if ($validated['payment_method'] === 'gopay') {
            if ($montant > $facture->solde) {
                return redirect()->back()->withErrors(['montant' => "Il reste {$facture->solde} à payer."]);
            }

            return $this->payerParGoPay($facture, $montant, $validated['telephone']);
        }

        $mode = self::MODES[$validated['payment_method']];
        // Préfixe : une même référence bancaire ne sert qu'une fois par hôpital.
        $reference = $mode === Paiement::VIREMENT ? "VIR:{$facture->proprietaite_id}:{$validated['reference']}" : null;
        if ($reference && Paiement::where('reference', $reference)->exists()) {
            return redirect()->back()->withErrors(['reference' => 'Cette référence de virement est déjà enregistrée.']);
        }

        $paiement = $this->facturation->encaisser($facture, $montant, $mode, $request->user(), $reference, $validated['devise_recue'] ?? null);

        return redirect()->route('factures.show', $facture)
            ->with('success', "Paiement enregistré, reçu {$paiement->num_recu}.");
    }

    /**
     * Retour du portail GoPay. L'arrivée sur cette page ne prouve rien :
     * le statut est toujours vérifié auprès de GoPay.
     */
    public function success(Request $request, Facture $facture)
    {
        $page = redirect()->route('factures.show', $facture);

        if ($this->gopay->synchroniser($facture, $request->user())) {
            return $page->with('success', 'Le paiement a été effectué avec succès !');
        }

        return $facture->statut === Facture::PAYEE
            ? $page->with('success', 'Cette facture est payée.')
            : $page->with('warning', 'GoPay n\'a pas encore confirmé ce paiement. Vérifiez à nouveau dans quelques instants.');
    }

    public function cancel(Facture $facture)
    {
        return redirect()->route('factures.show', $facture)->with('error', 'Le paiement a été annulé.');
    }

    public function recu(Paiement $paiement)
    {
        abort_unless($paiement->num_recu && ! $paiement->annule_le, 404);
        $paiement->load('facture', 'releve.entreprise', 'user');

        return Pdf::loadView('facturation::recu', ['paiement' => $paiement, 'hopital' => $paiement->proprietaite])
            ->setPaper('a5')->download("recu-{$paiement->num_recu}.pdf");
    }

    public function annuler(Request $request, Paiement $paiement)
    {
        abort_unless($paiement->facture_id, 404);
        $data = $request->validate(['motif' => 'required|string|max:255']);
        $this->facturation->annulerPaiement($paiement, $data['motif'], $request->user());

        return redirect()->back()->with('success', 'Paiement annulé.');
    }

    /** Reste à payer dans chaque devise acceptée dont le taux est connu. @return array<string, array{montant: float, taux: float}> */
    private function equivalents(Facture $facture): array
    {
        $devise = $this->facturation->devise($facture);

        return collect([$devise, ...Devise::autorisees($facture->proprietaite)])->unique()
            ->mapWithKeys(fn ($d) => [$d => $this->change->taux($facture->proprietaite_id, $devise, $d)])->filter()
            ->map(fn (float $taux, string $d) => ['montant' => $d === $devise ? $facture->solde : $this->change->equivalent($facture->solde, $taux, $d), 'taux' => $taux])
            ->all();
    }

    private function payerParGoPay(Facture $facture, float $montant, string $telephone)
    {
        try {
            $response = $this->gopay->initier($facture, $montant, $telephone);
        } catch (GoPayException $e) {
            Log::error('GoPay Init Error: ' . $e->getMessage());

            return redirect()->back()->with('error', 'Erreur de communication avec le service de paiement GoPay.');
        }

        return $response->isSuccessful() && $response->url
            ? Inertia::location($response->url)
            : redirect()->back()->with('error', 'Erreur GoPay: ' . $response->message);
    }

    private function refuserSiNonPayable(Facture $facture)
    {
        if ($facture->estPayable()) {
            return null;
        }

        return redirect()->route('factures.show', $facture)
            ->with('error', $facture->statut === Facture::PAYEE ? 'Cette facture est déjà payée.' : 'Cette pièce n\'attend pas de paiement.');
    }
}
