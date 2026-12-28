<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */


namespace App\Support;

use App\Modules\Extensions;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Une personne ou une salle ne peut pas être à deux endroits. Chaque module répond pour ce qu'il
 * connaît (rendez-vous, congés, bloc, imagerie) par les points « personne.occupee » et « salle.occupee ».
 */
class Disponibilite
{
    /** @param  array{0: string, 1: int}|null  $sauf  la pièce qu'on est en train de modifier, par exemple ['rendezvous', 12] */
    public static function personne(int $user, \Carbon\CarbonInterface $debut, \Carbon\CarbonInterface $fin, ?array $sauf = null): ?string
    {
        return array_values(Extensions::appeler('personne.occupee', $user, $debut, $fin, $sauf))[0] ?? null;
    }

    public static function salle(string $salle, \Carbon\CarbonInterface $debut, \Carbon\CarbonInterface $fin, ?array $sauf = null): ?string
    {
        return array_values(Extensions::appeler('salle.occupee', mb_strtolower(trim($salle)), $debut, $fin, $sauf))[0] ?? null;
    }

    /** Refuse un créneau déjà pris. */
    public static function exiger(string $champ, ?int $user, ?string $salle, \Carbon\CarbonInterface $debut, \Carbon\CarbonInterface $fin, ?array $sauf = null): void
    {
        $refus = ($user ? self::personne($user, $debut, $fin, $sauf) : null) ?? (filled($salle) ? self::salle($salle, $debut, $fin, $sauf) : null);
        if ($refus) {
            throw ValidationException::withMessages([$champ => $refus]);
        }
    }
}
