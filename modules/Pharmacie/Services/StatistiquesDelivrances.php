<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Pharmacie\Services;

use App\Modules\Statistiques;
use App\Support\Graphique;
use App\Support\Periode;
use Illuminate\Database\Eloquent\Builder;
use Modules\Pharmacie\Models\Delivrance;

class StatistiquesDelivrances extends Statistiques
{
    public function titre(): string
    {
        return 'Délivrance des médicaments';
    }

    public function aide(): string
    {
        return 'Ordonnances servies et médicaments les plus délivrés.';
    }

    public function droit(): string
    {
        return 'DELIVRANCES:READ';
    }

    public function partie(): string
    {
        return 'Examens et pharmacie';
    }

    public function chiffres(Periode $periode): array
    {
        $delivrances = $periode->filtrer($this->delivrances(), 'delivrances.created_at');

        return [
            'Délivrances' => $this->nombre((clone $delivrances)->count()),
            'Ordonnances servies' => $this->nombre((clone $delivrances)->distinct()->count('ordonnance_id')),
            'Unités délivrées' => $this->nombre(-(int) $this->sorties($delivrances)->sum('mouvements_stock.quantite')),
            'Délivrances annulées' => $this->nombre($periode->filtrer(Delivrance::whereNotNull('annulee_le'), 'created_at')->count()),
        ];
    }

    public function graphiques(Periode $periode): array
    {
        $sorties = $this->sorties($periode->filtrer($this->delivrances(), 'delivrances.created_at'))->join('produits', 'produits.id', '=', 'mouvements_stock.produit_id');

        return [
            $this->activite($periode),
            Graphique::classement('Médicaments les plus délivrés', $this->parValeur($sorties, 'produits.designation_prod', mesure: '-sum(mouvements_stock.quantite)'), 'Quantités sorties du stock.', '', 'Unités'),
        ];
    }

    public function tableauDeBord(Periode $periode): array
    {
        return [$this->activite($periode)];
    }

    private function activite(Periode $periode): array
    {
        return Graphique::barres('Délivrances d\'ordonnances', $periode->etiquettes(), ['Délivrances' => $periode->serie($this->delivrances(), 'delivrances.created_at')]);
    }

    private function delivrances(): Builder
    {
        return Delivrance::query()->whereNull('annulee_le');
    }

    private function sorties(Builder $delivrances): Builder
    {
        return (clone $delivrances)->join('mouvements_stock', 'mouvements_stock.delivrance_id', '=', 'delivrances.id')->where('mouvements_stock.type', 'Délivrance');
    }
}
