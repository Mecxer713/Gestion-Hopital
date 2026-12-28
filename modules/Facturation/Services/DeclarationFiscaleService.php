<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Services;

use App\Models\Proprietaite;
use Illuminate\Support\Facades\Log;
use KongoConnect\Sdk\Facades\KongoConnect;
use KongoConnect\Sdk\Models\FiscalTransactionRequest;
use Modules\Facturation\Models\Facture;
use Modules\Facturation\Models\FactureLigne;
use RuntimeException;

class DeclarationFiscaleService
{
    /** Taux de chaque groupe de taxe de l'hôpital. @return array<string, float> */
    public function groupes(?Proprietaite $hopital): array
    {
        $fiscal = $hopital?->fiscal_settings ?? [];

        return [
            $this->groupeParDefaut($hopital) => ($fiscal['tva_enabled'] ?? false) ? (float) ($fiscal['tva_rate'] ?? 16) : 0.0,
        ] + collect($fiscal['groupes_taxe'] ?? [])->mapWithKeys(fn ($g) => [$g['code'] => (float) $g['taux']])->all();
    }

    public function groupeParDefaut(?Proprietaite $hopital): string
    {
        return $hopital?->fiscal_settings['groupe_defaut'] ?? 'A';
    }

    /** Les prix sont toutes taxes comprises : la taxe est extraite ligne par ligne, puis regroupée. */
    public function taxes(Facture $facture): array
    {
        $hopital = $facture->proprietaite;
        $defaut = $this->groupeParDefaut($hopital);
        $tauxDefaut = $this->groupes($hopital)[$defaut];

        // Une ancienne facture sans détail compte comme une seule ligne.
        $lignes = $facture->lignes->isNotEmpty() ? $facture->lignes : collect([new FactureLigne(['total' => $facture->montant_total])]);
        $detail = $lignes
            ->groupBy(fn (FactureLigne $l) => ($l->groupe_taxe ?? $defaut) . '|' . (float) ($l->taux_taxe ?? $tauxDefaut))
            ->map(function ($lignes, string $cle) {
                [$groupe, $taux] = explode('|', $cle);
                $ttc = round($lignes->sum(fn ($l) => (float) $l->total), 2);
                $ht = round($ttc / (1 + (float) $taux / 100), 2);

                return ['groupe' => $groupe, 'taux' => (float) $taux, 'ht' => $ht, 'taxe' => round($ttc - $ht, 2), 'ttc' => $ttc];
            })->sortKeys()->values();

        return [
            'taxe_nom' => $hopital?->fiscal_settings['tax_name'] ?? 'TVA',
            'detail' => $detail->all(),
            'montant_ht' => round($detail->sum('ht'), 2),
            'montant_taxe' => round($detail->sum('taxe'), 2),
            'montant_ttc' => (float) $facture->montant_total,
        ];
    }

    /**
     * Déclare une facture soldée ou un avoir. Une panne n'empêche jamais l'encaissement :
     * elle est notée, et la commande factures:declarer essaie de nouveau.
     */
    public function declarer(Facture $facture): void
    {
        if ($facture->kongo_code_dgi) {
            return;
        }
        $hopital = $facture->proprietaite;
        $nif = $hopital?->fiscal_settings['nif'] ?? config('kongoconnect.nif', '');
        if (empty($nif)) {
            Log::warning('KongoFiscal: NIF non configuré. Configurez-le dans Settings > Fiscal > NIF.');

            return;
        }

        try {
            $avoir = $facture->type_piece === Facture::AVOIR;
            $defaut = $this->groupeParDefaut($hopital);
            $tauxDefaut = $this->groupes($hopital)[$defaut];

            $response = $this->envoyer(new FiscalTransactionRequest(
                transactionId: 'TX-' . $facture->id . '-' . time(),
                payload: [
                    'nif'  => $nif,
                    'type' => $avoir ? 'FA' : 'FV',
                    'mode' => 'TTC',
                    'rn'   => $facture->num_facture,
                    'isf'  => substr($facture->num_facture, 0, 10),
                    'items' => $facture->lignes->values()->map(fn (FactureLigne $ligne, int $i) => [
                        'code'     => str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                        'name'     => $ligne->libelle,
                        'quantity' => abs((float) $ligne->quantite),
                        'price'    => round((float) $ligne->prix_unitaire / (1 + (float) ($ligne->taux_taxe ?? $tauxDefaut) / 100), 2),
                        'taxGroup' => $ligne->groupe_taxe ?? $defaut,
                    ])->all(),
                    'operator' => ['name' => auth()->user()?->name ?? 'Admin'],
                    // Code DGI de la facture que cet avoir corrige.
                    ...($avoir ? ['reference' => $facture->origine->kongo_code_dgi] : []),
                ]
            ));

            $lire = fn (string $cle) => is_array($response) ? ($response[$cle] ?? $response['data'][$cle] ?? null) : null;
            if (! $lire('code_dgi')) {
                throw new RuntimeException('réponse sans code DGI');
            }
            $facture->update([
                ...collect(['isf', 'qr_code', 'code_dgi', 'nid', 'compteurs', 'heure'])->mapWithKeys(fn ($cle) => ["kongo_{$cle}" => $lire($cle)])->all(),
                'declaration_echec_le' => null,
            ]);
        } catch (\Throwable $e) {
            Log::error("KongoFiscal Error for Facture {$facture->id}: " . $e->getMessage());
            $facture->update(['declaration_echec_le' => now(), 'declaration_essais' => $facture->declaration_essais + 1]);
        }
    }

    /** Seul point de contact avec KongoFiscal : les tests le remplacent. */
    protected function envoyer(FiscalTransactionRequest $demande): mixed
    {
        KongoConnect::init();

        return KongoConnect::sendTransaction($demande);
    }
}
