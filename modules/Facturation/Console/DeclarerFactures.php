<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Console;

use Illuminate\Console\Command;
use Modules\Facturation\Models\Facture;
use Modules\Facturation\Services\DeclarationFiscaleService;

class DeclarerFactures extends Command
{
    private const ESSAIS = 24;

    protected $signature = 'factures:declarer';

    protected $description = 'Déclare de nouveau les factures dont l\'envoi à KongoFiscal a échoué';

    /** Seulement les échecs notés : une ancienne facture jamais envoyée n'est pas déclarée par surprise. */
    public function handle(DeclarationFiscaleService $fiscal): int
    {
        $reussies = $echecs = 0;
        foreach (Facture::with('proprietaite', 'lignes', 'origine')->whereNotNull('declaration_echec_le')->whereNull('kongo_code_dgi')
            ->where('declaration_essais', '<', self::ESSAIS)->lazyById(50) as $facture) {
            $fiscal->declarer($facture);
            $facture->kongo_code_dgi ? $reussies++ : $echecs++;
        }
        $this->info("Déclarées : {$reussies}. En échec : {$echecs}.");

        return self::SUCCESS;
    }
}
