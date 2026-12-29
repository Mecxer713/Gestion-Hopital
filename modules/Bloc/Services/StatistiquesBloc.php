<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Bloc\Services;

use App\Support\Listes;
use App\Modules\Statistiques;
use App\Support\Graphique;
use App\Support\Periode;
use Modules\Bloc\Models\Intervention;

class StatistiquesBloc extends Statistiques
{
    public function titre(): string
    {
        return 'Bloc opératoire';
    }

    public function aide(): string
    {
        return 'Interventions par spécialité, anesthésie et salle.';
    }

    public function droit(): string
    {
        return 'BLOC:READ';
    }

    public function partie(): string
    {
        return 'Soins';
    }

    const STATUTS = [Intervention::TERMINEE, Intervention::EN_COURS, Intervention::PROGRAMMEE, Intervention::ANNULEE];

    public function chiffres(Periode $periode): array
    {
        $interventions = $periode->filtrer(Intervention::query(), 'debut');
        $statuts = $this->parValeur($interventions, 'statut', self::STATUTS);
        $terminees = (clone $interventions)->where('statut', Intervention::TERMINEE);

        return [
            'Interventions terminées' => $this->nombre($statuts[Intervention::TERMINEE]),
            'En urgence' => $this->taux((clone $terminees)->where('urgente', true)->count(), $statuts[Intervention::TERMINEE]),
            'Durée moyenne' => $this->nombre($this->duree($terminees, 'commencee_le', 'fin', 60), 'min'),
            'Annulées' => $this->taux($statuts[Intervention::ANNULEE], array_sum($statuts)),
        ];
    }

    public function graphiques(Periode $periode): array
    {
        $terminees = $periode->filtrer(Intervention::query(), 'debut')->where('interventions.statut', Intervention::TERMINEE);

        return [
            $this->parStatut($periode),
            Graphique::classement('Interventions terminées par spécialité', $this->parValeur($terminees, 'type', Listes::toutes('bloc.types'))),
            Graphique::classement('Type d\'anesthésie', $this->parValeur($terminees, 'anesthesie', Listes::toutes('bloc.anesthesies'))),
            Graphique::classement('Interventions par salle', $this->parValeur((clone $terminees)->leftJoin('salles_bloc', 'salles_bloc.id', '=', 'interventions.salle_id'), 'salles_bloc.nom')),
            $this->parAge('Patients opérés par âge et sexe', $terminees, 'debut'),
        ];
    }

    public function parSoignant(Periode $periode): array
    {
        $terminees = $periode->filtrer(Intervention::query(), 'debut')->where('interventions.statut', Intervention::TERMINEE)->leftJoin('users', 'users.id', '=', 'interventions.chirurgien_id');

        return [Graphique::classement('Interventions par chirurgien', $this->parValeur($terminees, 'users.name', maximum: 20))];
    }

    public function tableauDeBord(Periode $periode): array
    {
        return [$this->parStatut($periode)];
    }

    private function parStatut(Periode $periode): array
    {
        return Graphique::empile('Interventions au bloc', $periode->etiquettes(), $periode->series(Intervention::query(), 'debut', 'statut', self::STATUTS));
    }
}
