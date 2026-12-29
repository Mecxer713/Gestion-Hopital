<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\RH\Services;

use App\Support\Listes;
use App\Modules\Statistiques;
use App\Support\Graphique;
use App\Support\Periode;
use Modules\Administration\Models\Agent;
use Modules\Agenda\Models\Garde;
use Modules\RH\Models\Conge;

class StatistiquesPersonnel extends Statistiques
{
    public function titre(): string
    {
        return 'Personnel et gardes';
    }

    public function aide(): string
    {
        return 'Gardes, astreintes, absences et congés.';
    }

    public function droit(): string
    {
        return 'CONGES:READ';
    }

    public function partie(): string
    {
        return 'Moyens';
    }

    public function chiffres(Periode $periode): array
    {
        $gardes = $this->parValeur($periode->filtrer(Garde::query(), 'debut'), 'type', Listes::toutes('agenda.gardes'));
        $conges = $periode->filtrer(Conge::where('statut', Conge::ACCORDE), 'du');

        return [
            'Services' => $this->nombre($gardes['Service']),
            'Gardes' => $this->nombre($gardes['Garde']),
            'Astreintes' => $this->nombre($gardes['Astreinte']),
            'Absences' => $this->nombre($gardes[Garde::ABSENCE]),
            'Congés accordés' => $this->nombre((clone $conges)->count()),
            'Jours de congé' => $this->nombre($conges->get(['id', 'du', 'au'])->sum('jours')),
        ];
    }

    public function etat(): array
    {
        return ['Agents' => $this->nombre(Agent::count())];
    }

    public function graphiques(Periode $periode): array
    {
        return [
            $this->planning($periode),
            Graphique::classement('Agents par catégorie', $this->parValeur(Agent::query(), 'categorie'), 'Effectif d\'aujourd\'hui.'),
            Graphique::classement('Congés accordés par motif', $this->parValeur($periode->filtrer(Conge::where('statut', Conge::ACCORDE), 'du'), 'type', Listes::toutes('rh.conges'))),
        ];
    }

    public function tableauDeBord(Periode $periode): array
    {
        return [$this->planning($periode)];
    }

    private function planning(Periode $periode): array
    {
        return Graphique::empile('Planning du personnel', $periode->etiquettes(), $periode->series(Garde::query(), 'debut', 'type', Listes::toutes('agenda.gardes')), 'Nombre de créneaux, par date de début.');
    }
}
