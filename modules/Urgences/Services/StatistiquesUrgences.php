<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Urgences\Services;

use App\Support\Listes;
use App\Modules\Statistiques;
use App\Support\Graphique;
use App\Support\Periode;
use Illuminate\Database\Eloquent\Builder;
use Modules\Urgences\Models\Passage;

class StatistiquesUrgences extends Statistiques
{
    public function titre(): string
    {
        return 'Urgences et tri';
    }

    public function aide(): string
    {
        return 'Gravité à l\'arrivée, délais d\'attente et orientation.';
    }

    public function droit(): string
    {
        return 'URGENCES:READ';
    }

    public function chiffres(Periode $periode): array
    {
        $passages = $periode->filtrer($this->passages(), 'arrive_le');
        $total = (clone $passages)->count();
        $orientations = $this->parValeur($passages, 'orientation', Listes::toutes('urgences.orientations'));

        return [
            'Passages' => $this->nombre($total),
            'Attente moyenne avant les soins' => $this->nombre($this->duree($passages, 'arrive_le', 'pris_en_charge_le', 60), 'min'),
            'Cas graves (niveaux 1 et 2)' => $this->taux((clone $passages)->whereIn('niveau', [1, 2])->count(), $total),
            'Hospitalisés' => $this->nombre($orientations['Hospitalisation']),
            'Partis sans soins' => $this->nombre($orientations['Parti sans soins']),
            'Décès' => $this->nombre($orientations[Passage::DECES]),
        ];
    }

    public function graphiques(Periode $periode): array
    {
        $passages = $periode->filtrer($this->passages(), 'arrive_le');
        $attentes = $delais = [];
        foreach (config('urgences.niveaux') as $niveau => ['nom' => $nom, 'minutes' => $minutes]) {
            $attentes["{$niveau}. {$nom}"] = $this->duree((clone $passages)->where('niveau', $niveau), 'arrive_le', 'pris_en_charge_le', 60);
            $delais[] = $minutes;
        }

        return [
            $this->parGravite($periode),
            Graphique::barres('Attente moyenne par gravité', array_keys($attentes), ['Attente mesurée' => array_values($attentes), 'Délai à ne pas dépasser' => $delais], 'De l\'arrivée à la prise en charge.', 'min'),
            $this->parHeure('Heures d\'arrivée', $passages, 'arrive_le'),
            Graphique::classement('Orientation après les soins', $this->parValeur((clone $passages)->where('statut', Passage::TERMINE), 'orientation', Listes::toutes('urgences.orientations'))),
            $this->parAge('Passages par âge et sexe', $passages, 'arrive_le'),
        ];
    }

    public function tableauDeBord(Periode $periode): array
    {
        return [$this->parGravite($periode)];
    }

    private function parGravite(Periode $periode): array
    {
        $niveaux = config('urgences.niveaux');
        $series = [];
        foreach ($periode->series($this->passages(), 'arrive_le', 'niveau', array_keys($niveaux)) as $niveau => $valeurs) {
            $series[isset($niveaux[$niveau]) ? "{$niveau}. {$niveaux[$niveau]['nom']}" : 'Non trié'] = $valeurs;
        }

        return Graphique::empile('Passages aux urgences par gravité', $periode->etiquettes(), $series);
    }

    private function passages(): Builder
    {
        return Passage::query()->where('file', 'Urgences');
    }
}
