<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Support;

/** Décrit un graphique ; resources/js/Components/Graphique.vue le dessine. */
class Graphique
{
    /** Au-delà de six couleurs, on ne les distingue plus. */
    const SERIES_MAX = 6;

    /** @param array<string, array<int, int|float|null>> $series nom => une valeur par étiquette */
    public static function courbe(string $titre, array $etiquettes, array $series, string $aide = '', string $unite = ''): array
    {
        return self::creer('courbe', $titre, $etiquettes, $series, $aide, $unite);
    }

    /** Barres côte à côte. */
    public static function barres(string $titre, array $etiquettes, array $series, string $aide = '', string $unite = ''): array
    {
        return self::creer('barres', $titre, $etiquettes, $series, $aide, $unite);
    }

    /** Barres empilées : les parts d'un total. */
    public static function empile(string $titre, array $etiquettes, array $series, string $aide = '', string $unite = ''): array
    {
        return self::creer('empile', $titre, $etiquettes, $series, $aide, $unite);
    }

    /** Classement : une barre horizontale par nom. @param array<string, int|float|null> $valeurs */
    public static function classement(string $titre, array $valeurs, string $aide = '', string $unite = '', string $serie = 'Nombre'): array
    {
        return self::creer('classement', $titre, array_map('strval', array_keys($valeurs)), [$serie => array_values($valeurs)], $aide, $unite);
    }

    /** Parts d'un tout, quatre au plus. @param array<string, int|float> $valeurs */
    public static function parts(string $titre, array $valeurs, string $aide = '', string $unite = ''): array
    {
        return count($valeurs) > 4 ? self::classement($titre, $valeurs, $aide, $unite)
            : self::creer('parts', $titre, array_map('strval', array_keys($valeurs)), ['Nombre' => array_values($valeurs)], $aide, $unite);
    }

    private static function creer(string $type, string $titre, array $etiquettes, array $series, string $aide, string $unite): array
    {
        if (count($series) > self::SERIES_MAX) {
            $reste = array_splice($series, self::SERIES_MAX - 1);
            $series['Autres'] = array_map(fn (...$v) => array_sum($v), ...array_values($reste));
        }

        return [
            'type' => $type, 'titre' => $titre, 'aide' => $aide, 'unite' => $unite, 'etiquettes' => array_values($etiquettes),
            'series' => array_map(fn ($nom, $valeurs) => ['nom' => (string) $nom, 'valeurs' => array_values($valeurs)], array_keys($series), $series),
        ];
    }
}
