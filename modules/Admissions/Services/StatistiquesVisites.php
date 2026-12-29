<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Admissions\Services;

use App\Support\Listes;
use App\Modules\Statistiques;
use App\Support\Graphique;
use App\Support\Periode;
use Illuminate\Database\Eloquent\Builder;
use Modules\Admissions\Models\Visite;

class StatistiquesVisites extends Statistiques
{
    public function titre(): string
    {
        return 'Visites et admissions';
    }

    public function aide(): string
    {
        return 'Arrivées à l\'accueil, services demandés et issues.';
    }

    public function droit(): string
    {
        return 'ADMISSIONS:READ';
    }

    public function chiffres(Periode $periode): array
    {
        $visites = $periode->filtrer($this->visites(), 'arrivee_le');

        return [
            'Visites' => $this->nombre((clone $visites)->count()),
            'Patients différents' => $this->nombre((clone $visites)->distinct()->count('patient_id')),
            'Durée moyenne d\'une visite' => $this->nombre($this->duree($visites, 'arrivee_le', 'sortie_le', 3600), 'h'),
            'Arrivées en ambulance' => $this->nombre((clone $visites)->where('mode_arrivee', 'Ambulance')->count()),
        ];
    }

    public function etat(): array
    {
        return ['Visites en cours' => $this->nombre(Visite::enCours()->count())];
    }

    public function graphiques(Periode $periode): array
    {
        $visites = $periode->filtrer($this->visites(), 'arrivee_le');

        return [
            $this->parType($periode),
            Graphique::classement('Visites par service', $this->parValeur((clone $visites)->leftJoin('services', 'services.id', '=', 'visites.service_id'), 'services.nom')),
            $this->parHeure('Heures d\'arrivée', $visites, 'arrivee_le'),
            Graphique::classement('Mode d\'arrivée', $this->parValeur($visites, 'mode_arrivee', Listes::toutes('admissions.modes'))),
            Graphique::classement('Issue des visites terminées', $this->parValeur((clone $visites)->where('visites.statut', Visite::TERMINEE), 'issue', Listes::toutes('admissions.issues'))),
        ];
    }

    public function tableauDeBord(Periode $periode): array
    {
        return [$this->parType($periode)];
    }

    private function parType(Periode $periode): array
    {
        return Graphique::empile('Visites par type', $periode->etiquettes(), $periode->series($this->visites(), 'arrivee_le', 'type', Listes::toutes('admissions.types')));
    }

    private function visites(): Builder
    {
        return Visite::query()->where('visites.statut', '!=', Visite::ANNULEE);
    }
}
