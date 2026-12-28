<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Modules;

use Closure;

/**
 * Points d'extension. Un module ouvre un point, les autres y ajoutent leur part :
 * il les accueille sans les connaître, et sans dépendre d'eux.
 */
class Extensions
{
    /** @var array<string, array<string, Closure>> */
    private array $points = [];

    public static function ajouter(string $point, string $cle, Closure $contribution): void
    {
        app(self::class)->points[$point][$cle] = $contribution;
    }

    /** Résultats non nuls des contributions, par clé. */
    public static function appeler(string $point, mixed ...$arguments): array
    {
        return array_filter(
            array_map(fn (Closure $c) => $c(...$arguments), app(self::class)->points[$point] ?? []),
            fn ($resultat) => $resultat !== null,
        );
    }
}
