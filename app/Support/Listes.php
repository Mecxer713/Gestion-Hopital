<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Support;

use App\Models\OptionListe;
use App\Modules\Registre;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;

/**
 * Listes de choix de l'application. Chaque module déclare les siennes dans listes() avec leurs
 * options de départ ; chaque hôpital ajoute, masque ou range ensuite les options à l'écran.
 * Une fiche garde le texte choisi : changer une liste ne modifie jamais une fiche existante.
 */
class Listes
{
    const AUTRE = 'Autre';

    private ?array $catalogue = null;

    /** @var array<int, array<string, array>> hôpital => liste => lignes */
    private array $reglages = [];

    /** Options proposées dans un formulaire. @return array<int, string> */
    public static function valeurs(string $liste): array
    {
        return app(self::class)->options($liste)->where('actif', true)->pluck('valeur')->all();
    }

    /** Toutes les options, même masquées : pour les rapports et les filtres. @return array<int, string> */
    public static function toutes(string $liste): array
    {
        return app(self::class)->options($liste)->pluck('valeur')->all();
    }

    /** Règle de contrôle. L'option déjà choisie sur la fiche reste acceptée, même masquée depuis. */
    public static function regle(string $liste, ?string $actuelle = null): In
    {
        return Rule::in(array_filter([...self::valeurs($liste), $actuelle], fn ($v) => $v !== null));
    }

    /** @return array<string, array{module: string, libelle: string, options: array<int, string>, fixes: array<int, string>, aide: string}> */
    public function catalogue(): array
    {
        if ($this->catalogue === null) {
            $this->catalogue = [];
            foreach (Registre::actifs() as $module) {
                foreach ($module::listes() as $code => $l) {
                    $this->catalogue[$code] = ['module' => $module::nom(), 'aide' => '', 'fixes' => [], ...$l];
                }
            }
        }

        return $this->catalogue;
    }

    /** @return \Illuminate\Support\Collection<int, array{id: ?int, valeur: string, ajoutee: bool, fixe: bool, actif: bool}> */
    public function options(string $liste)
    {
        $l = $this->catalogue()[$liste];
        $reglages = $this->reglages($liste);
        $options = [];
        foreach ($l['options'] as $i => $valeur) {
            $r = $reglages[$valeur] ?? null;
            $fixe = in_array($valeur, $l['fixes'], true);
            $options[] = [
                'id' => $r?->id, 'valeur' => $valeur, 'ajoutee' => false, 'fixe' => $fixe, 'actif' => $fixe || ! $r || $r->actif,
                // « Autre » reste en dernier tant que personne n'a rangé la liste.
                'ordre' => $r?->ordre ?? ($valeur === self::AUTRE ? 1_000_000 : ($i + 1) * 10),
            ];
        }
        foreach ($reglages as $valeur => $r) {
            if ($r->ajoutee && ! in_array($valeur, $l['options'], true)) {
                $options[] = ['id' => $r->id, 'valeur' => $valeur, 'ajoutee' => true, 'fixe' => false, 'actif' => $r->actif, 'ordre' => $r->ordre ?? 100_000 + $r->id];
            }
        }

        return collect($options)->sortBy('ordre')->map(fn (array $o) => array_diff_key($o, ['ordre' => 1]))->values();
    }

    public function ajouter(string $liste, string $valeur): void
    {
        // Une option rangée en dernier, juste avant « Autre » si la liste a déjà été rangée à la main.
        $rangee = collect($this->reglages($liste))->contains(fn ($r) => $r->ordre !== null);
        OptionListe::create(['liste' => $liste, 'valeur' => $valeur, 'ajoutee' => true, 'actif' => true]);
        $this->oublier();
        if ($rangee) {
            $valeurs = $this->options($liste)->pluck('valeur')->reject(fn ($v) => $v === $valeur)->values();
            $place = $valeurs->last() === self::AUTRE ? $valeurs->count() - 1 : $valeurs->count();
            $this->ranger($liste, $valeurs->splice(0, $place)->push($valeur)->concat($valeurs)->all());
        }
    }

    public function activer(string $liste, string $valeur, bool $actif): void
    {
        OptionListe::updateOrCreate(['liste' => $liste, 'valeur' => $valeur, 'proprietaite_id' => Tenant::id()], ['actif' => $actif]);
        $this->oublier();
    }

    /** @param  array<int, string>  $valeurs  toutes les options, dans l'ordre voulu */
    public function ranger(string $liste, array $valeurs): void
    {
        DB::transaction(function () use ($liste, $valeurs) {
            foreach ($valeurs as $i => $valeur) {
                OptionListe::updateOrCreate(['liste' => $liste, 'valeur' => $valeur, 'proprietaite_id' => Tenant::id()], ['ordre' => ($i + 1) * 10]);
            }
        });
        $this->oublier();
    }

    public function oublier(): void
    {
        $this->reglages = [];
    }

    /** @return array<string, object> */
    private function reglages(string $liste): array
    {
        $hopital = Tenant::id();
        if ($hopital === null) {
            return [];
        }
        $this->reglages[$hopital] ??= DB::table('options_listes')->where('proprietaite_id', $hopital)->orderBy('id')->get()
            ->groupBy('liste')->map(fn ($lignes) => $lignes->each(function ($l) {
                $l->actif = (bool) $l->actif;
                $l->ajoutee = (bool) $l->ajoutee;
            })->keyBy('valeur')->all())->all();

        return $this->reglages[$hopital][$liste] ?? [];
    }
}
