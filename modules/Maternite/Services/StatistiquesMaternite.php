<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Maternite\Services;

use App\Support\Listes;
use App\Modules\Statistiques;
use App\Support\Graphique;
use App\Support\Periode;
use Illuminate\Database\Eloquent\Builder;
use Modules\Maternite\Models\Accouchement;
use Modules\Maternite\Models\Grossesse;
use Modules\Maternite\Models\NouveauNe;

class StatistiquesMaternite extends Statistiques
{
    public function titre(): string
    {
        return 'Maternité et naissances';
    }

    public function aide(): string
    {
        return 'Accouchements, naissances et suivi des grossesses.';
    }

    public function droit(): string
    {
        return 'MATERNITE:READ';
    }

    public function partie(): string
    {
        return 'Soins';
    }

    /** Poids de naissance en grammes : tranche => minimum. */
    const POIDS = ['Moins de 1 500 g' => 0, '1 500 à 2 499 g' => 1500, '2 500 à 3 999 g' => 2500, '4 000 g et plus' => 4000];

    public function chiffres(Periode $periode): array
    {
        // Les mêmes calculs que le rapport sanitaire.
        $i = app(MaterniteService::class)->indicateurs($periode->debut->copy(), $periode->fin->copy()->endOfDay())['Maternité'];

        return [
            'Accouchements' => $this->nombre($i['Accouchements']),
            'Césariennes' => $this->taux($i['Césariennes'], $i['Accouchements']),
            'Naissances vivantes' => $this->nombre($i['Naissances vivantes']),
            'Mort-nés' => $this->nombre($i['Mort-nés']),
            'Nés vivants de moins de 2 500 g' => $this->taux($i['Nés vivants de moins de 2 500 g'], $i['Naissances vivantes']),
            'Décès maternels' => $this->nombre($i['Décès maternels']),
            'Visites prénatales' => $this->nombre($i['Visites prénatales']),
        ];
    }

    public function etat(): array
    {
        return ['Grossesses en cours' => $this->nombre(Grossesse::where('statut', Grossesse::EN_COURS)->count())];
    }

    public function graphiques(Periode $periode): array
    {
        $enfants = $this->enfants($periode);
        $poids = array_fill_keys(array_keys(self::POIDS), 0);
        foreach ((clone $enfants)->where('etat', NouveauNe::VIVANT)->whereNotNull('poids')->pluck('poids') as $p) {
            $poids[array_key_last(array_filter(self::POIDS, fn (int $minimum) => $p >= $minimum))]++;
        }
        $visites = Grossesse::query()->join('suivis_grossesse', 'suivis_grossesse.grossesse_id', '=', 'grossesses.id');

        return [
            $this->parMode($periode),
            Graphique::classement('Poids des enfants nés vivants', $poids),
            Graphique::parts('État des enfants à la naissance', $this->parValeur($enfants, 'etat', NouveauNe::ETATS)),
            Graphique::parts('État des mères', $this->parValeur($periode->filtrer(Accouchement::query(), 'date'), 'etat_mere', Listes::toutes('maternite.etats'))),
            Graphique::barres('Visites de suivi', $periode->etiquettes(), $periode->series($visites, 'suivis_grossesse.date', 'suivis_grossesse.type', ['Prénatale', 'Postnatale'])),
        ];
    }

    public function tableauDeBord(Periode $periode): array
    {
        return [$this->parMode($periode)];
    }

    private function parMode(Periode $periode): array
    {
        return Graphique::empile('Accouchements', $periode->etiquettes(), $periode->series(Accouchement::query(), 'date', 'mode', Listes::toutes('maternite.accouchements')));
    }

    private function enfants(Periode $periode): Builder
    {
        return NouveauNe::whereIn('accouchement_id', $periode->filtrer(Accouchement::query(), 'date')->select('id'));
    }
}
