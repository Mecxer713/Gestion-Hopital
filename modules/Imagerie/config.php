<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

return [
    // Taille d'un fichier, en Mo. À accorder avec upload_max_filesize et post_max_size de PHP.
    'taille_max' => (int) env('IMAGERIE_TAILLE_MAX', 50),
];
