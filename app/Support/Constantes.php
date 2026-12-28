<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Support;

/** Constantes vitales, communes au tri et aux soins infirmiers. */
class Constantes
{
    /** Mesure => [libellé, unité, minimum, maximum] : hors de ces bornes, c'est une faute de frappe. */
    const MESURES = [
        'ta_systolique' => ['Tension, maximum', 'mmHg', 30, 300],
        'ta_diastolique' => ['Tension, minimum', 'mmHg', 10, 200],
        'pouls' => ['Pouls', '/min', 10, 300],
        'respiration' => ['Respiration', '/min', 3, 120],
        'temperature' => ['Température', '°C', 25, 45],
        'saturation' => ['Saturation en oxygène', '%', 20, 100],
        'glasgow' => ['Score de Glasgow', '/15', 3, 15],
        'douleur' => ['Douleur', '/10', 0, 10],
        'poids' => ['Poids', 'kg', 0.3, 350],
    ];

    /** @return array{0: array<string, mixed>, 1: array<string, string>} règles de validation et noms des champs */
    public static function regles(string $champ, string $presence = 'nullable'): array
    {
        $regles = [$champ => "{$presence}|array:".implode(',', array_keys(self::MESURES))];
        $noms = [$champ => 'constantes'];
        foreach (self::MESURES as $cle => [$nom, , $minimum, $maximum]) {
            $regles["{$champ}.{$cle}"] = "nullable|numeric|between:{$minimum},{$maximum}";
            $noms["{$champ}.{$cle}"] = $nom;
        }

        return [$regles, $noms];
    }

    /** Mesures saisies, en nombres. */
    public static function nettoyer(?array $mesures): array
    {
        return array_map(floatval(...), array_filter($mesures ?? [], fn ($v) => $v !== null && $v !== ''));
    }

    public static function texte(?array $mesures): string
    {
        return collect($mesures)->map(fn ($v, $cle) => self::MESURES[$cle][0]." {$v} ".self::MESURES[$cle][1])->join(', ');
    }
}
