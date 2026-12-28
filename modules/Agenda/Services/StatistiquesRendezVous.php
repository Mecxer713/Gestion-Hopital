<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Agenda\Services;

use App\Modules\Statistiques;
use App\Support\Graphique;
use App\Support\Periode;
use Modules\Agenda\Models\RendezVous;

class StatistiquesRendezVous extends Statistiques
{
    public function titre(): string
    {
        return 'Rendez-vous';
    }

    public function aide(): string
    {
        return 'Rendez-vous honorés, manqués et annulés.';
    }

    public function droit(): string
    {
        return 'RENDEZVOUS:READ';
    }

    public function chiffres(Periode $periode): array
    {
        $statuts = $this->parValeur($periode->filtrer(RendezVous::query(), 'date_heure'), 'statut', RendezVous::STATUTS);

        return [
            'Rendez-vous' => $this->nombre(array_sum($statuts)),
            'Honorés' => $this->nombre($statuts['Terminé']),
            'Manqués' => $this->nombre($statuts['Absent']),
            'Annulés' => $this->nombre($statuts['Annulé']),
            'Taux d\'absence' => $this->taux($statuts['Absent'], $statuts['Terminé'] + $statuts['Absent']),
        ];
    }

    public function graphiques(Periode $periode): array
    {
        $rendezVous = $periode->filtrer(RendezVous::query(), 'date_heure');

        return [
            $this->parStatut($periode),
            Graphique::classement('Types de consultation', $this->parValeur($rendezVous, 'type_consultation')),
            $this->parHeure('Heures des rendez-vous', $rendezVous, 'date_heure'),
        ];
    }

    public function parSoignant(Periode $periode): array
    {
        $rendezVous = $periode->filtrer(RendezVous::query(), 'date_heure')->join('users', 'users.id', '=', 'rendez_vouses.medecin_id');

        return [Graphique::classement('Rendez-vous par médecin', $this->parValeur($rendezVous, 'users.name', maximum: 20))];
    }

    public function tableauDeBord(Periode $periode): array
    {
        return [$this->parStatut($periode)];
    }

    private function parStatut(Periode $periode): array
    {
        return Graphique::empile('Rendez-vous par statut', $periode->etiquettes(), $periode->series(RendezVous::query(), 'date_heure', 'statut', RendezVous::STATUTS));
    }
}
