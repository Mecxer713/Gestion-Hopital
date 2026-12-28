<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

/*
| Modules du logiciel. L'ordre compte pour les migrations et le démarrage :
| un module vient après ceux dont il dépend.
*/

return [
    'liste' => [
    ],

    // Noms séparés par des virgules, par exemple « Maternite,Imagerie ».
    'desactives' => array_values(array_filter(array_map('trim', explode(',', (string) env('MODULES_DESACTIVES', ''))))),
];
