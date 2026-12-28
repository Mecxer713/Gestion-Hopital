<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Impression\Services;

use Illuminate\Support\Str;

/** Code-barres Code 128, jeu B : lettres, chiffres et ponctuation. */
class Code128
{
    /** Largeurs des barres et des espaces de chaque symbole. */
    private const SYMBOLES = '212222 222122 222221 121223 121322 131222 122213 122312 132212 221213 221312 231212 112232 122132 122231 113222 123122 123221 223211 221132 221231 213212 223112 312131 311222 321122 321221 312212 322112 322211 212123 212321 232121 111323 131123 131321 112313 132113 132311 211313 231113 231311 112133 112331 132131 113123 113321 133121 313121 211331 231131 213113 213311 213131 311123 311321 331121 312113 312311 332111 314111 221411 431111 111224 111422 121124 121421 141122 141221 112214 112412 122114 122411 142112 142211 241211 221114 413111 241112 134111 111242 121142 121241 114212 124112 124211 411212 421112 421211 212141 214121 412121 111143 111341 131141 114113 114311 411113 411311 113141 114131 311141 411131 211412 211214 211232';

    private const DEBUT_B = 104;

    private const FIN = '2331112';

    public static function nettoyer(string $texte): string
    {
        return preg_replace('/[^\x20-\x7E]/', '', Str::ascii($texte));
    }

    /** @return array<int, int> largeurs, en commençant par une barre */
    public static function largeurs(string $texte): array
    {
        $symboles = explode(' ', self::SYMBOLES);
        $codes = [self::DEBUT_B];
        $controle = self::DEBUT_B;
        foreach (str_split(self::nettoyer($texte)) as $i => $caractere) {
            if ($caractere === '') {
                continue;
            }
            $codes[] = $code = ord($caractere) - 32;
            $controle += $code * ($i + 1);
        }
        $codes[] = $controle % 103;

        return array_map(intval(...), str_split(implode('', array_map(fn ($c) => $symboles[$c], $codes)).self::FIN));
    }

    public static function svg(string $texte): string
    {
        $x = 10; // marge blanche exigée par les lecteurs
        $barres = '';
        foreach (self::largeurs($texte) as $i => $largeur) {
            if ($i % 2 === 0) {
                $barres .= "<rect x=\"{$x}\" y=\"0\" width=\"{$largeur}\" height=\"10\"/>";
            }
            $x += $largeur;
        }
        $x += 10;

        return "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 {$x} 10\" preserveAspectRatio=\"none\" width=\"100%\" height=\"100%\" shape-rendering=\"crispEdges\">{$barres}</svg>";
    }
}
