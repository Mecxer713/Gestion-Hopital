<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Modules;

use App\Droits\Droits;
use App\Models\User;
use LogicException;

/** Liste des modules et de leur état. Elle est lue dans config/modules.php. */
class Registre
{
    /** @return array<int, class-string<Module>> */
    public static function tous(): array
    {
        return config('modules.liste', []);
    }

    /** @param  class-string<Module>  $module */
    public static function actif(string $module): bool
    {
        return ! in_array($module::nom(), config('modules.desactives', []), true);
    }

    /** @return array<int, class-string<Module>> */
    public static function actifs(): array
    {
        return array_values(array_filter(self::tous(), self::actif(...)));
    }

    /** Refuse une configuration incohérente dès le démarrage, avec un message clair. */
    public static function verifier(): void
    {
        foreach (config('modules.desactives', []) as $nom) {
            $module = collect(self::tous())->first(fn ($m) => $m::nom() === $nom)
                ?? throw new LogicException("MODULES_DESACTIVES : le module « {$nom} » n'existe pas.");
            if ($module::obligatoire()) {
                throw new LogicException("MODULES_DESACTIVES : le module « {$nom} » est obligatoire.");
            }
        }
        foreach (self::actifs() as $module) {
            foreach ($module::dependances() as $dependance) {
                if (! self::actif($dependance)) {
                    throw new LogicException("Le module « {$module::nom()} » a besoin de « {$dependance::nom()} », qui est désactivé.");
                }
            }
        }
    }

    /** Menu de cette personne, dans l'ordre d'affichage. */
    public static function menu(User $user): array
    {
        return collect(self::actifs())->flatMap(fn ($m) => $m::menu())
            ->filter(fn (array $e) => isset($e['si']) ? $e['si']($user) : app(Droits::class)->ouvreRoute($user, $e['route']))
            ->sortBy('ordre')
            ->map(fn (array $e) => collect($e)->except('si', 'ordre')->all())
            ->values()->all();
    }
}
