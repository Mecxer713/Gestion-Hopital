<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Support;

use App\Models\Proprietaite;

/** Devises d'un hôpital, réglées dans ses paramètres financiers. */
class Devise
{
    public static function parDefaut(?Proprietaite $hopital): string
    {
        return $hopital?->financial_settings['default_currency'] ?? 'USD';
    }

    /** @return array<int, string> */
    public static function autorisees(?Proprietaite $hopital): array
    {
        return array_values(array_unique([
            self::parDefaut($hopital),
            ...($hopital?->financial_settings['allowed_currencies'] ?? ['USD', 'CDF', 'EUR']),
        ]));
    }
}
