<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\SoinsInfirmiers\Services;

use App\Support\Listes;
use App\Modules\Statistiques;
use App\Support\Graphique;
use App\Support\Periode;
use Modules\SoinsInfirmiers\Models\ReleveConstantes;
use Modules\SoinsInfirmiers\Models\SoinPlanifie;

class StatistiquesSoins extends Statistiques
{
    public function titre(): string
    {
        return 'Soins infirmiers';
    }

    public function aide(): string
    {
        return 'Soins prévus, faits et non faits, et constantes relevées.';
    }

    public function droit(): string
    {
        return 'SOINS:READ';
    }

    public function partie(): string
    {
        return 'Soins';
    }

    const STATUTS = [SoinPlanifie::FAIT, SoinPlanifie::NON_FAIT, SoinPlanifie::A_FAIRE];

    public function chiffres(Periode $periode): array
    {
        $soins = $periode->filtrer(SoinPlanifie::query(), 'prevu_le')->where('prevu_le', '<=', now()->toDateTimeString());
        $statuts = $this->parValeur($soins, 'statut', self::STATUTS);

        return [
            'Soins prévus' => $this->nombre(array_sum($statuts)),
            'Soins faits' => $this->taux($statuts[SoinPlanifie::FAIT], array_sum($statuts)),
            'Soins non faits' => $this->nombre($statuts[SoinPlanifie::NON_FAIT]),
            'Soins sans réponse' => $this->nombre($statuts[SoinPlanifie::A_FAIRE]),
            'Relevés de constantes' => $this->nombre($periode->filtrer(ReleveConstantes::query(), 'pris_le')->count()),
        ];
    }

    public function graphiques(Periode $periode): array
    {
        return [
            $this->execution($periode),
            Graphique::classement('Soins par type', $this->parValeur($periode->filtrer(SoinPlanifie::query(), 'prevu_le'), 'type', Listes::toutes('soins.types'))),
            Graphique::barres('Relevés de constantes', $periode->etiquettes(), ['Relevés' => $periode->serie(ReleveConstantes::query(), 'pris_le')]),
        ];
    }

    public function tableauDeBord(Periode $periode): array
    {
        return [$this->execution($periode)];
    }

    private function execution(Periode $periode): array
    {
        return Graphique::empile('Exécution des soins', $periode->etiquettes(), $periode->series(SoinPlanifie::query(), 'prevu_le', 'statut', self::STATUTS));
    }
}
