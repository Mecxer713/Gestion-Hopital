<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Période d'un rapport, découpée en jours, en semaines ou en mois selon sa longueur. */
class Periode
{
    const CHOIX = [
        'mois' => 'Ce mois-ci', 'mois_dernier' => 'Le mois dernier', 'trimestre' => '3 derniers mois', 'semestre' => '6 derniers mois', 'annee' => '12 derniers mois', 'libre' => 'Dates au choix',
    ];

    /** Trois ans : au-delà, les courbes ne se lisent plus. */
    const JOURS_MAX = 1100;

    public readonly Carbon $debut;

    public readonly Carbon $fin;

    public readonly string $pas;

    /** @var array<int, Carbon> premier jour de chaque tranche */
    private array $tranches = [];

    public function __construct(Carbon $debut, Carbon $fin, public readonly string $choix = 'libre')
    {
        $this->debut = $debut->copy()->startOfDay();
        $this->fin = $fin->copy()->startOfDay();
        $jours = $this->nombreJours();
        $this->pas = $jours <= 31 ? 'jour' : ($jours <= 100 ? 'semaine' : 'mois');

        for ($t = $this->debut->copy(); $t->lte($this->fin); $t = $this->suivante($t)) {
            $this->tranches[] = $t;
        }
    }

    public static function choisie(string $choix): self
    {
        $mois = now()->startOfMonth();

        return match ($choix) {
            'mois_dernier' => new self($mois->copy()->subMonth(), $mois->copy()->subDay(), $choix),
            'trimestre' => new self($mois->copy()->subMonths(2), today(), $choix),
            'semestre' => new self($mois->copy()->subMonths(5), today(), $choix),
            'annee' => new self($mois->copy()->subMonths(11), today(), $choix),
            default => new self($mois, today(), 'mois'),
        };
    }

    /** Lit « periode », « du » et « au » dans une adresse. */
    public static function depuis(Request $request, string $defaut = 'mois'): self
    {
        $data = $request->validate([
            'periode' => 'nullable|in:' . implode(',', array_keys(self::CHOIX)),
            'du' => 'nullable|required_if:periode,libre|date_format:Y-m-d|before_or_equal:today',
            'au' => 'nullable|required_if:periode,libre|date_format:Y-m-d|after_or_equal:du|before_or_equal:today',
        ], [], ['du' => 'date de début', 'au' => 'date de fin']);
        if (($data['periode'] ?? null) !== 'libre') {
            return self::choisie($data['periode'] ?? $defaut);
        }
        $fin = Carbon::parse($data['au']);

        return new self(Carbon::parse($data['du'])->max($fin->copy()->subDays(self::JOURS_MAX)), $fin);
    }

    /** Autant de jours, juste avant. */
    public function precedente(): self
    {
        return new self($this->debut->copy()->subDays($this->nombreJours()), $this->debut->copy()->subDay());
    }

    public function nombreJours(): int
    {
        return (int) $this->debut->diffInDays($this->fin) + 1;
    }

    public function texte(): string
    {
        return "Du {$this->debut->format('d/m/Y')} au {$this->fin->format('d/m/Y')}";
    }

    /** @return array{choix: string, du: string, au: string, texte: string} */
    public function pourPage(): array
    {
        return ['choix' => $this->choix, 'du' => $this->debut->toDateString(), 'au' => $this->fin->toDateString(), 'texte' => $this->texte()];
    }

    /** @return array<int, string> */
    public function etiquettes(): array
    {
        return array_map(fn (Carbon $t) => match ($this->pas) {
            'jour' => $t->format('d/m'),
            'semaine' => 'Sem. du ' . $t->format('d/m'),
            default => $t->translatedFormat('M Y'),
        }, $this->tranches);
    }

    /** @return array<int, array{0: Carbon, 1: Carbon}> début de chaque tranche et début de la suivante */
    public function bornes(): array
    {
        $apres = $this->fin->copy()->addDay();

        return array_map(fn (Carbon $t) => [$t, $this->suivante($t)->min($apres)], $this->tranches);
    }

    /** Garde les lignes de la période, que la colonne contienne une date ou une date et une heure. */
    public function filtrer(Builder $requete, string $colonne): Builder
    {
        return $requete->where($colonne, '>=', $this->debut->toDateString())->where($colonne, '<', $this->fin->copy()->addDay()->toDateString());
    }

    /** Un total par tranche. @return array<int, int|float> */
    public function serie(Builder $requete, string $colonne, string $mesure = 'count(*)'): array
    {
        return $this->series($requete, $colonne, "'total'", ['total'], $mesure)['total'];
    }

    /**
     * Un total par tranche et par groupe. Une valeur hors de la liste est réunie dans « Autre ou non précisé ».
     *
     * @param  array<int, string|int>  $groupes
     * @return array<string, array<int, int|float>>
     */
    public function series(Builder $requete, string $colonne, string $groupe, array $groupes, string $mesure = 'count(*)'): array
    {
        // Du texte, et non date() : une date mal écrite dans une ancienne fiche ne doit pas bloquer le rapport.
        $jour = 'substr(cast(' . $requete->getQuery()->getGrammar()->wrap($colonne) . ' as varchar(30)), 1, 10)';
        $vide = array_fill(0, count($this->tranches), 0);
        $series = array_fill_keys($groupes, $vide);
        $lignes = $this->filtrer(clone $requete, $colonne)->toBase()->selectRaw("{$jour} as jour, {$groupe} as groupe, {$mesure} as total")->groupByRaw('1, 2')->get();
        foreach ($lignes as $l) {
            $nom = array_key_exists((string) $l->groupe, $series) ? $l->groupe : 'Autre ou non précisé';
            $series[$nom] ??= $vide;
            $series[$nom][$this->rang($l->jour)] += $l->total + 0;
        }

        return $series;
    }

    private function rang(string $jour): int
    {
        $rang = 0;
        foreach ($this->tranches as $i => $t) {
            if ($t->toDateString() > $jour) {
                break;
            }
            $rang = $i;
        }

        return $rang;
    }

    private function suivante(Carbon $t): Carbon
    {
        return match ($this->pas) {
            'jour' => $t->copy()->addDay(),
            'semaine' => $t->copy()->startOfWeek()->addWeek(),
            default => $t->copy()->startOfMonth()->addMonth(),
        };
    }
}
