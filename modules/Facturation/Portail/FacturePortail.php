<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Portail;

use App\Support\DocumentPatient;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Modules\Facturation\Models\Facture;
use Modules\Facturation\Services\FacturationService;
use Modules\Facturation\Services\PaiementGoPayService;
use Symfony\Component\HttpFoundation\Response;

class FacturePortail extends DocumentPatient
{
    public function __construct(private FacturationService $facturation, private PaiementGoPayService $gopay) {}

    public function roles(): array
    {
        return ['SuperAdmin', 'Admin', 'Comptable', 'Réceptionniste'];
    }

    public function lister(int $patient): array
    {
        return $this->visibles($patient)->latest('id')->limit(50)->get()
            ->map(fn (Facture $f) => ['id' => $f->id, 'titre' => "Facture {$f->num_facture} du " . Carbon::parse($f->date_facture)->format('d/m/Y')])->all();
    }

    public function trouver(int $id, int $patient): ?Facture
    {
        return $this->visibles($patient)->find($id);
    }

    /** @param  Facture  $document */
    public function resume(Model $document): array
    {
        $devise = $this->facturation->devise($document);
        $montant = fn ($v) => number_format((float) $v, 2, ',', ' ') . " {$devise}";

        return [
            'titre' => "Facture {$document->num_facture}",
            'lignes' => [
                'Date' => Carbon::parse($document->date_facture)->format('d/m/Y'), 'Total' => $montant($document->montant_total),
                'Votre part' => $montant($document->part_patient), 'Déjà payé' => $montant($document->montant_paye), 'Reste à payer' => $montant(max(0, $document->solde)),
            ],
            'payer' => $document->estPayable() && $document->solde > 0 && config('gopay.api_key')
                ? ['montant' => $document->solde, 'devise' => $devise, 'telephone' => $document->patient?->tel_pat] : null,
        ];
    }

    public function pdf(Model $document): Response
    {
        return Pdf::loadView('facturation::facture', $this->facturation->preparePdfData($document))->download("facture-{$document->num_facture}.pdf");
    }

    public function payer(Model $document, string $telephone): ?string
    {
        $reponse = $this->gopay->initier($document, $document->solde, $telephone);

        return $reponse->isSuccessful() ? $reponse->url : null;
    }

    public function actualiser(Model $document): void
    {
        $this->gopay->synchroniser($document, null);
        $document->refresh();
    }

    private function visibles(int $patient)
    {
        return Facture::where('patient_id', $patient)->where('statut', '!=', Facture::ANNULEE);
    }
}
