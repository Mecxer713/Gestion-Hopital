<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Hospitalisation\Services;

use App\Support\Listes;
use App\Modules\Statistiques;
use App\Support\Graphique;
use App\Support\Periode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Modules\Hospitalisation\Models\Chambre;
use Modules\Hospitalisation\Models\Hebergement;

class StatistiquesHospitalisation extends Statistiques
{
    public function titre(): string
    {
        return 'Hospitalisation et mortalité';
    }

    public function aide(): string
    {
        return 'Séjours, occupation des lits, durée et décès.';
    }

    public function droit(): string
    {
        return 'HEBERGEMENTS:READ';
    }

    public function partie(): string
    {
        return 'Soins';
    }

    /** Durée du séjour en nuits : tranche => minimum. */
    const DUREES = ['Moins d\'une nuit' => 0, '1 à 2 nuits' => 1, '3 à 6 nuits' => 3, '7 à 13 nuits' => 7, '14 nuits et plus' => 14];

    public function chiffres(Periode $periode): array
    {
        $sorties = $periode->filtrer(Hebergement::query(), 'dateSortie');
        $total = (clone $sorties)->count();
        $deces = (clone $sorties)->where('issue', 'Décédé')->count();

        return [
            'Admissions' => $this->nombre($periode->filtrer(Hebergement::query(), 'dateCreation')->count()),
            'Sorties' => $this->nombre($total),
            'Durée moyenne de séjour' => $this->nombre($this->duree($sorties, 'dateCreation', 'dateSortie', 86400), 'nuits'),
            'Lits occupés' => $this->nombre($this->occupation($periode->debut, $periode->fin)['taux'], '%'),
            'Décès' => $this->nombre($deces),
            'Mortalité' => $this->taux($deces, $total),
        ];
    }

    public function etat(): array
    {
        return ['Patients hospitalisés' => $this->nombre(Hebergement::enCours()->count()), 'Lits' => $this->nombre((int) Chambre::sum('capacite'))];
    }

    public function graphiques(Periode $periode): array
    {
        $sorties = $periode->filtrer(Hebergement::query(), 'dateSortie');
        $admissions = $periode->filtrer(Hebergement::query(), 'dateCreation');

        return [
            $this->occupationParTranche($periode),
            Graphique::barres('Admissions et sorties', $periode->etiquettes(), ['Admissions' => $periode->serie(Hebergement::query(), 'dateCreation'), 'Sorties' => $periode->serie(Hebergement::query(), 'dateSortie')]),
            Graphique::classement('Admissions par service', $this->parValeur((clone $admissions)->leftJoin('chambres', 'chambres.id', '=', 'hebergements.chambre_id')->leftJoin('services', 'services.id', '=', 'chambres.service_id'), 'services.nom'), 'Service de la chambre.'),
            Graphique::classement('Durée des séjours terminés', $this->durees($sorties)),
            Graphique::classement('Issue des séjours', $this->parValeur($sorties, 'issue', Listes::toutes('hospitalisation.issues'))),
            $this->parAge('Admissions par âge et sexe', $admissions, 'dateCreation'),
            $this->parAge('Décès par âge et sexe', (clone $sorties)->where('issue', 'Décédé'), 'dateSortie'),
        ];
    }

    public function tableauDeBord(Periode $periode): array
    {
        return [$this->occupationParTranche($periode)];
    }

    /** Nuits occupées sur nuits possibles, avec le nombre de lits actuel. */
    public function occupation(Carbon $debut, Carbon $fin): array
    {
        $debut = $debut->copy()->startOfDay();
        $limite = $fin->copy()->startOfDay()->addDay()->min(Carbon::tomorrow());

        return $this->remplissage($this->presents($debut, $limite), $debut, $limite, (int) Chambre::sum('capacite'));
    }

    private function occupationParTranche(Periode $periode): array
    {
        $sejours = $this->presents($periode->debut, $periode->fin->copy()->addDay());
        $lits = (int) Chambre::sum('capacite');
        $taux = array_map(fn (array $b) => $this->remplissage($sejours, $b[0], $b[1], $lits)['taux'], $periode->bornes());

        return Graphique::courbe('Occupation des lits', $periode->etiquettes(), ['Lits occupés' => $taux], 'Calculée avec le nombre de lits actuel.', '%');
    }

    /** Séjours qui touchent la période : [entrée, sortie ou null]. */
    private function presents(Carbon $debut, Carbon $limite): Collection
    {
        return Hebergement::where('dateCreation', '<', $limite->toDateString())
            ->where(fn ($q) => $q->whereNull('dateSortie')->orWhere('dateSortie', '>', $debut->toDateString()))
            ->toBase()->get(['dateCreation', 'dateSortie'])
            ->map(fn ($s) => [Carbon::parse($s->dateCreation)->startOfDay(), $s->dateSortie ? Carbon::parse($s->dateSortie)->startOfDay() : null]);
    }

    private function remplissage(Collection $sejours, Carbon $debut, Carbon $limite, int $lits): array
    {
        $nuits = max(0, (int) $debut->diffInDays($limite));
        $occupees = $nuits === 0 ? 0 : $sejours->sum(fn (array $s) => max(0, (int) $s[0]->max($debut)->diffInDays(($s[1] ?? $limite)->min($limite))));
        $possibles = $lits * $nuits;

        return [
            'lits' => $lits, 'nuits_occupees' => $occupees, 'nuits_possibles' => $possibles,
            'taux' => $possibles ? round($occupees * 100 / $possibles, 1) : null,
        ];
    }

    private function durees(Builder $sorties): array
    {
        $totaux = array_fill_keys(array_keys(self::DUREES), 0);
        foreach ((clone $sorties)->toBase()->select('dateCreation', 'dateSortie')->cursor() as $s) {
            $nuits = max(0, (int) round((strtotime(substr($s->dateSortie, 0, 10)) - strtotime(substr($s->dateCreation, 0, 10))) / 86400));
            $totaux[array_key_last(array_filter(self::DUREES, fn (int $minimum) => $nuits >= $minimum))]++;
        }

        return $totaux;
    }
}
