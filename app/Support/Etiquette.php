<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Support;

/** Raccourcis pour décrire le dessin fourni avec une étiquette. Positions et tailles en millimètres, texte en points. */
class Etiquette
{
    public static function texte(string $texte, float $x, float $y, float $largeur, float $hauteur, float $taille = 8, bool $gras = false, string $aligne = 'gauche'): array
    {
        return ['type' => 'texte', ...compact('texte', 'x', 'y', 'largeur', 'hauteur', 'taille', 'gras', 'aligne')];
    }

    public static function code(string $type, string $texte, float $x, float $y, float $largeur, float $hauteur): array
    {
        return [...self::texte($texte, $x, $y, $largeur, $hauteur), 'type' => $type];
    }
}
