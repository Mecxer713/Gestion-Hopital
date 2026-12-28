<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Numéros continus et uniques par hôpital : P-000001, FAC-000001... */
class Numero
{
    /**
     * @param  string|null  $table    table où le numéro doit être libre (anciens numéros aléatoires)
     */
    public static function suivant(int $hopital, string $cle, string $prefixe, ?string $table = null, ?string $colonne = null): string
    {
        return DB::transaction(function () use ($hopital, $cle, $prefixe, $table, $colonne) {
            $ligne = ['proprietaite_id' => $hopital, 'cle' => $cle];
            DB::table('compteurs')->insertOrIgnore([...$ligne, 'valeur' => 0]);

            // Verrou : deux guichets n'obtiennent jamais le même numéro.
            $valeur = (int) DB::table('compteurs')->where($ligne)->lockForUpdate()->value('valeur');

            do {
                $valeur++;
                $numero = $prefixe . '-' . str_pad((string) $valeur, 6, '0', STR_PAD_LEFT);
            } while ($table && DB::table($table)->where('proprietaite_id', $hopital)->where($colonne, $numero)->exists());

            DB::table('compteurs')->where($ligne)->update(['valeur' => $valeur]);

            return $numero;
        });
    }
}
