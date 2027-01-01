<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Support;

/** Retrouve le fichier Vue d'une page, dans le noyau ou dans un module. */
class PageVue
{
    public static function fichier(string $composant): string
    {
        $noyau = "resources/js/Pages/{$composant}.vue";
        if (is_file(base_path($noyau))) {
            return $noyau;
        }
        $module = glob(base_path("modules/*/Pages/{$composant}.vue"))[0] ?? null;

        return $module ? ltrim(str_replace('\\', '/', substr($module, strlen(base_path()))), '/') : $noyau;
    }
}
