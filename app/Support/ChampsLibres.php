<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Support;

use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Champs qu'un hôpital ajoute lui-même, sans programmer. Une définition :
 * ['cle' => 'tabac', 'libelle' => 'Tabac', 'type' => 'choix', 'options' => ['Oui', 'Non'], 'requis' => false, 'aide' => null].
 */
class ChampsLibres
{
    const TYPES = [
        'section' => 'Titre de partie', 'texte' => 'Texte court', 'long' => 'Texte long', 'nombre' => 'Nombre', 'date' => 'Date',
        'ouinon' => 'Oui ou non', 'choix' => 'Un choix', 'multiple' => 'Plusieurs choix',
    ];

    /** Règles pour enregistrer une définition. */
    public static function reglesDefinition(string $champ = 'champs'): array
    {
        return [
            $champ => 'present|array|max:80',
            "{$champ}.*.cle" => ['nullable', 'string', 'max:60', 'regex:/^[a-z0-9_]+$/', 'distinct'],
            "{$champ}.*.libelle" => 'required|string|max:200',
            "{$champ}.*.type" => ['required', Rule::in(array_keys(self::TYPES))],
            "{$champ}.*.options" => "exclude_unless:{$champ}.*.type,choix,multiple|required|array|min:1|max:50",
            "{$champ}.*.options.*" => 'required|string|max:150|distinct',
            "{$champ}.*.requis" => 'boolean',
            "{$champ}.*.aide" => 'nullable|string|max:300',
        ];
    }

    public static function nomsDefinition(string $champ = 'champs'): array
    {
        return ["{$champ}.*.libelle" => 'libellé', "{$champ}.*.options" => 'choix proposés', "{$champ}.*.options.*" => 'choix', "{$champ}.*.cle" => 'clé'];
    }

    /** Donne une clé stable aux nouveaux champs : renommer un champ ne perd pas ses réponses. */
    public static function normaliser(array $champs): array
    {
        $prises = array_filter(array_column($champs, 'cle'));

        return array_values(array_map(function (array $c) use (&$prises) {
            if (empty($c['cle'])) {
                $base = mb_substr(Str::slug($c['libelle'], '_') ?: 'champ', 0, 50);
                for ($cle = $base, $i = 2; in_array($cle, $prises, true); $i++) {
                    $cle = "{$base}_{$i}";
                }
                $prises[] = $c['cle'] = $cle;
            }

            return ['cle' => $c['cle'], 'libelle' => $c['libelle'], 'type' => $c['type'], 'options' => array_values($c['options'] ?? []), 'requis' => (bool) ($c['requis'] ?? false), 'aide' => $c['aide'] ?? null];
        }, $champs));
    }

    /** @return array{0: array<string, mixed>, 1: array<string, string>} règles de saisie et noms des champs */
    public static function regles(array $champs, string $racine = 'valeurs', bool $complet = true): array
    {
        $regles = [$racine => 'nullable|array'];
        $noms = [];
        foreach ($champs as $c) {
            if ($c['type'] === 'section') {
                continue;
            }
            $cle = "{$racine}.{$c['cle']}";
            $noms[$cle] = $noms["{$cle}.*"] = $c['libelle'];
            $regles[$cle] = [$complet && $c['requis'] ? 'required' : 'nullable', ...match ($c['type']) {
                'long' => ['string', 'max:20000'], 'nombre' => ['numeric'], 'date' => ['date'], 'ouinon' => ['boolean'],
                'choix' => [Rule::in($c['options'])], 'multiple' => ['array'], default => ['string', 'max:500'],
            }];
            if ($c['type'] === 'multiple') {
                $regles["{$cle}.*"] = [Rule::in($c['options'])];
            }
        }

        return [$regles, $noms];
    }

    /** Réponses lisibles : [libellé, texte], les champs vides en moins. */
    public static function afficher(array $champs, ?array $valeurs, bool $vides = false): array
    {
        return collect($champs)->map(function (array $c) use ($valeurs) {
            $v = $valeurs[$c['cle']] ?? null;
            $texte = match (true) {
                $c['type'] === 'section', $v === null, $v === '', $v === [] => '',
                $c['type'] === 'ouinon' => $v ? 'Oui' : 'Non',
                $c['type'] === 'date' => \Illuminate\Support\Carbon::parse($v)->format('d/m/Y'),
                is_array($v) => implode(', ', $v),
                default => (string) $v,
            };

            return ['cle' => $c['cle'], 'libelle' => $c['libelle'], 'type' => $c['type'], 'texte' => $texte];
        })->filter(fn ($l) => $vides || $l['type'] === 'section' || $l['texte'] !== '')->values()->all();
    }
}
