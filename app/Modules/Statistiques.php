<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Modules;

use App\Models\User;
use App\Support\Graphique;
use App\Support\Periode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Chiffres et graphiques d'un module, sans aucun nom de patient. Le module les déclare au point
 * « statistiques » ; le tableau de bord et les rapports médicaux les affichent à qui en a le droit.
 */
abstract class Statistiques
{
    /** Âge en années révolues : tranche => âge minimum. */
    const AGES = ['Moins de 1 an' => 0, '1 à 4 ans' => 1, '5 à 14 ans' => 5, '15 à 24 ans' => 15, '25 à 49 ans' => 25, '50 à 64 ans' => 50, '65 ans et plus' => 65];

    abstract public function titre(): string;

    abstract public function aide(): string;

    /** Droit nécessaire, en plus de celui d'ouvrir les rapports. */
    abstract public function droit(): string;

    /** Faux : seulement sur le tableau de bord, pas dans les rapports médicaux. */
    public function medical(): bool
    {
        return true;
    }

    /** Partie du sommaire des rapports. */
    public function partie(): string
    {
        return 'Parcours du patient';
    }

    /** Chiffres de la période, comparés à la précédente. @return array<string, array{valeur: int|float|null, unite: string}> */
    public function chiffres(Periode $periode): array
    {
        return [];
    }

    /** Situation d'aujourd'hui, sans comparaison. @return array<string, array{valeur: int|float|null, unite: string}> */
    public function etat(): array
    {
        return [];
    }

    /** @return array<int, array> voir App\Support\Graphique */
    public function graphiques(Periode $periode): array
    {
        return [];
    }

    /** @return array<int, array{titre: string, colonnes: array, lignes: array}> */
    public function tableaux(Periode $periode): array
    {
        return [];
    }

    /** Activité de chaque soignant : montrée avec un droit à part. @return array<int, array> */
    public function parSoignant(Periode $periode): array
    {
        return [];
    }

    /** Graphiques à montrer sur le tableau de bord. @return array<int, array> */
    public function tableauDeBord(Periode $periode): array
    {
        return [];
    }

    /** Statistiques que cette personne peut voir. @return array<string, self> */
    public static function pour(User $user): array
    {
        return array_filter(Extensions::appeler('statistiques'), fn (self $s) => $user->can($s->droit()));
    }

    protected function nombre(int|float|null $valeur, string $unite = ''): array
    {
        return ['valeur' => $valeur, 'unite' => $unite];
    }

    /** Part en pour cent, ou null quand le total est nul. */
    protected function taux(int|float $part, int|float $total): array
    {
        return ['valeur' => $total > 0 ? round($part * 100 / $total, 1) : null, 'unite' => '%'];
    }

    /**
     * Nombre de lignes par valeur d'une colonne. Avec une liste, l'ordre est gardé et les zéros sont montrés ;
     * sinon les plus fréquentes viennent d'abord.
     */
    protected function parValeur(Builder $requete, string $expression, ?array $liste = null, int $maximum = 10, string $mesure = 'count(*)'): array
    {
        $trouves = (clone $requete)->toBase()->selectRaw("{$expression} as nom, {$mesure} as total")->groupByRaw('1')->orderByRaw('2 desc, 1')
            ->when($liste === null, fn ($q) => $q->limit($maximum))->get();
        $totaux = array_fill_keys($liste ?? [], 0);
        foreach ($trouves as $l) {
            $nom = $l->nom === null || $l->nom === '' ? 'Non précisé' : (string) $l->nom;
            if ($liste !== null && ! array_key_exists($nom, $totaux) && $nom !== 'Non précisé') {
                $nom = 'Autre';
            }
            $totaux[$nom] = ($totaux[$nom] ?? 0) + $l->total;
        }

        return $totaux;
    }

    /** Durée moyenne entre deux colonnes, dans l'unité donnée en secondes. */
    protected function duree(Builder $requete, string $de, string $a, int $unite): ?float
    {
        $somme = $nombre = 0;
        foreach ((clone $requete)->whereNotNull($de)->whereNotNull($a)->toBase()->select(["{$de} as de", "{$a} as a"])->cursor() as $l) {
            $somme += max(0, strtotime($l->a) - strtotime($l->de));
            $nombre++;
        }

        return $nombre ? round($somme / $nombre / $unite, 1) : null;
    }

    /** Arrivées par heure de la journée. */
    protected function parHeure(string $titre, Builder $requete, string $colonne): array
    {
        $heures = array_map(fn (int $h) => sprintf('%02d', $h), range(0, 23));
        $colonne = $requete->getQuery()->getGrammar()->wrap($colonne);
        $totaux = $this->parValeur($requete, "substr(cast({$colonne} as varchar(30)), 12, 2)", $heures);

        return Graphique::barres($titre, array_map(fn ($h) => "{$h} h", $heures), ['Nombre' => array_map(fn ($h) => $totaux[$h], $heures)], 'Total de la période, par heure de la journée.');
    }

    /** Patients par âge, le jour de l'événement, et par sexe. */
    protected function parAge(string $titre, Builder $requete, string $jour, string $patient = 'patient_id'): array
    {
        $grammaire = $requete->getQuery()->getGrammar();
        $evenements = (clone $requete)->toBase()->selectRaw("{$grammaire->wrap($patient)} as patient, {$grammaire->wrap($jour)} as jour");
        $lignes = DB::query()->fromSub($evenements, 'e')->leftJoin('patients', 'patients.id', '=', 'e.patient')->select('patients.date_naissance', 'patients.sexe', 'e.jour')->cursor();

        $vide = array_fill_keys(array_keys(self::AGES), 0);
        $series = ['Femmes' => $vide, 'Hommes' => $vide];
        $inconnus = 0;
        foreach ($lignes as $l) {
            $sexe = ['F' => 'Femmes', 'M' => 'Hommes'][$l->sexe] ?? null;
            if (! $sexe || ! $l->date_naissance) {
                $inconnus++;

                continue;
            }
            $series[$sexe][self::tranche($l->date_naissance, $l->jour)]++;
        }

        return Graphique::barres($titre, array_keys($vide), $series, $inconnus ? "{$inconnus} sans âge ou sans sexe connu : non comptés ici." : '');
    }

    private static function tranche(string $naissance, string $jour): string
    {
        $age = max(0, intdiv((int) str_replace('-', '', substr($jour, 0, 10)) - (int) str_replace('-', '', substr($naissance, 0, 10)), 10000));

        return array_key_last(array_filter(self::AGES, fn (int $minimum) => $age >= $minimum));
    }
}
