<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Administration\Services;

use App\Support\Listes;
use Closure;
use Illuminate\Support\Str;

/** Contrôle d'une nouvelle option, à l'écran comme à l'import. */
class OptionsListe
{
    public function __construct(private Listes $listes) {}

    public function regles(string $liste): array
    {
        return ['valeur' => ['required', 'string', 'max:60', function (string $champ, string $valeur, Closure $refuser) use ($liste) {
            // « masculin » et « Masculin » seraient deux lignes pour la même chose dans les rapports.
            $deja = $this->listes->options($liste)->first(fn (array $o) => Str::slug($o['valeur']) === Str::slug($valeur) && Str::slug($valeur) !== '' || $o['valeur'] === $valeur);
            $deja && $refuser("« {$deja['valeur']} » est déjà dans cette liste" . ($deja['actif'] ? '.' : ', mais masquée. Proposez-la à nouveau.'));
        }]];
    }
}
