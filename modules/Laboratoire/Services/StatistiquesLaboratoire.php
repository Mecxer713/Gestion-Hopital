<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Laboratoire\Services;

use App\Support\Listes;
use App\Modules\Statistiques;
use App\Support\Graphique;
use App\Support\Periode;
use Illuminate\Database\Eloquent\Builder;
use Modules\Laboratoire\Models\ExamenLabo;

class StatistiquesLaboratoire extends Statistiques
{
    public function titre(): string
    {
        return 'Laboratoire';
    }

    public function aide(): string
    {
        return 'Examens demandés, délais et résultats hors norme.';
    }

    public function droit(): string
    {
        return 'LABO:READ';
    }

    public function partie(): string
    {
        return 'Examens et pharmacie';
    }

    public function chiffres(Periode $periode): array
    {
        $examens = $periode->filtrer($this->examens(), 'examen_labos.created_at');
        $total = (clone $examens)->count();
        $resultats = $this->resultats($examens);

        return [
            'Examens demandés' => $this->nombre($total),
            'Terminés' => $this->taux((clone $examens)->where('statut', 'Terminé')->count(), $total),
            'Urgents' => $this->nombre((clone $examens)->where('urgent', true)->count()),
            'Délai moyen, de la demande au résultat' => $this->nombre($this->duree($examens, 'examen_labos.created_at', 'valide_le', 3600), 'h'),
            'Résultats hors norme' => $this->taux((clone $resultats)->where('resultat_labos.anormal', true)->count(), $resultats->count()),
        ];
    }

    public function graphiques(Periode $periode): array
    {
        $examens = $periode->filtrer($this->examens(), 'examen_labos.created_at');

        return [
            $this->parType($periode),
            Graphique::classement('Examens les plus demandés', $this->parValeur((clone $examens)->leftJoin('modeles_examen', 'modeles_examen.id', '=', 'examen_labos.modele_examen_id'), 'coalesce(modeles_examen.nom, examen_labos.type_examen)')),
            Graphique::classement('Résultats le plus souvent hors norme', $this->parValeur($this->resultats($examens)->where('resultat_labos.anormal', true), 'resultat_labos.parametre')),
            Graphique::classement('Nature des prélèvements', $this->parValeur($examens, 'nature_prelevement')),
            Graphique::parts('État des examens', $this->parValeur($examens, 'statut', ['En attente', 'En cours', 'Terminé'])),
        ];
    }

    public function tableauDeBord(Periode $periode): array
    {
        return [$this->parType($periode)];
    }

    private function parType(Periode $periode): array
    {
        return Graphique::empile('Examens de laboratoire', $periode->etiquettes(), $periode->series($this->examens(), 'examen_labos.created_at', 'type_examen', Listes::toutes('laboratoire.types')));
    }

    private function examens(): Builder
    {
        return ExamenLabo::query()->where('examen_labos.statut', '!=', 'Annulé');
    }

    private function resultats(Builder $examens): Builder
    {
        return (clone $examens)->join('resultat_labos', 'resultat_labos.examen_labo_id', '=', 'examen_labos.id');
    }
}
