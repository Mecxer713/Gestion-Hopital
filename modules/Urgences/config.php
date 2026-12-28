<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

// Tri à l'arrivée. L'équipe soignante de chaque hôpital doit valider ces délais.
return [
    'niveaux' => [
        1 => ['nom' => 'Vital', 'minutes' => 0],
        2 => ['nom' => 'Très urgent', 'minutes' => 10],
        3 => ['nom' => 'Urgent', 'minutes' => 30],
        4 => ['nom' => 'Peu urgent', 'minutes' => 60],
        5 => ['nom' => 'Non urgent', 'minutes' => 120],
    ],
];
