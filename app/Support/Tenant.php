<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Support;

use App\Models\Proprietaite;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;

/**
 * Point unique de résolution de l'hôpital courant.
 *
 * - SuperAdmin : l'hôpital choisi via le sélecteur (ou aucun = vue plateforme).
 * - Autres utilisateurs : toujours leur propre hôpital.
 */
class Tenant
{
    private static ?int $impose = null;

    /**
     * Exécute une tâche pour un hôpital précis, sans utilisateur connecté : API, lien d'un
     * patient, tâche planifiée. Les lectures et les écritures sont limitées à cet hôpital.
     */
    public static function pour(int $hopital, callable $tache): mixed
    {
        $avant = self::$impose;
        self::$impose = $hopital;
        try {
            return $tache();
        } finally {
            self::$impose = $avant;
        }
    }

    public static function estImpose(): bool
    {
        return self::$impose !== null;
    }

    public static function id(): ?int
    {
        if (self::$impose !== null) {
            return self::$impose;
        }

        $user = auth()->user();

        if (! $user) {
            return null;
        }

        $id = $user->hasRole('SuperAdmin')
            ? session('selected_hospital_id')
            : $user->proprietaite_id;

        return $id ? (int) $id : null;
    }

    public static function current(): ?Proprietaite
    {
        $id = self::id();

        return $id ? Proprietaite::find($id) : null;
    }

    /** Règle « unique » limitée à l'hôpital courant. */
    public static function unique(string $table, string $column): Unique
    {
        return Rule::unique($table, $column)->where('proprietaite_id', self::id());
    }

    /** Règle « exists » limitée à l'hôpital courant (et aux lignes non supprimées). */
    public static function exists(string $table, string $column = 'id', bool $softDeletes = true): Exists
    {
        $rule = Rule::exists($table, $column)->where('proprietaite_id', self::id());

        return $softDeletes ? $rule->whereNull('deleted_at') : $rule;
    }
}
