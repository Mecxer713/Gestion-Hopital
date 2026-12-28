<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Services;

use App\Modules\Statistiques;
use App\Support\Devise;
use App\Support\Graphique;
use App\Support\Periode;
use App\Support\Tenant;
use Modules\Facturation\Models\Facture;
use Modules\Facturation\Models\FactureLigne;
use Modules\Facturation\Models\Paiement;

class StatistiquesRecettes extends Statistiques
{
    public function titre(): string
    {
        return 'Recettes';
    }

    public function aide(): string
    {
        return 'Montants facturés et encaissés.';
    }

    public function droit(): string
    {
        return 'RAPPORTS:REVENUE';
    }

    public function medical(): bool
    {
        return false;
    }

    /** Dans la devise de l'hôpital seulement : additionner des devises n'a pas de sens. */
    public function tableauDeBord(Periode $periode): array
    {
        $devise = Devise::parDefaut(Tenant::current());
        $factures = Facture::where('statut', '!=', Facture::ANNULEE)->where('devise', $devise);
        $paiements = Paiement::valides()->where('devise_recue', $devise);
        $lignes = FactureLigne::query()->joinSub($periode->filtrer(clone $factures, 'date_facture')->select('id'), 'f', 'f.id', '=', 'facture_lignes.facture_id');

        return [
            Graphique::barres('Facturé et encaissé', $periode->etiquettes(), [
                'Facturé' => $periode->serie($factures, 'date_facture', 'sum(montant_total)'),
                'Encaissé' => $periode->serie($paiements, 'recu_le', 'sum(montant_recu)'),
            ], "En {$devise} seulement.", $devise),
            Graphique::classement('Facturé par service', $this->parValeur($lignes, 'categorie', mesure: 'sum(facture_lignes.total)'), "En {$devise} seulement.", $devise, 'Facturé'),
        ];
    }
}
