<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Support;

/** Image avec l'initiale d'un nom, dessinée ici : aucun nom n'est envoyé à un service externe. */
class Initiale
{
    public static function image(?string $nom, string $fond = '#3641f5', string $texte = '#ffffff'): string
    {
        $lettre = e(mb_strtoupper(mb_substr(trim((string) $nom), 0, 1)) ?: '?');

        return 'data:image/svg+xml;base64,' . base64_encode(
            "<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"128\" height=\"128\"><rect width=\"128\" height=\"128\" fill=\"{$fond}\"/>"
            . "<text x=\"64\" y=\"84\" font-family=\"sans-serif\" font-size=\"60\" font-weight=\"bold\" text-anchor=\"middle\" fill=\"{$texte}\">{$lettre}</text></svg>"
        );
    }
}
