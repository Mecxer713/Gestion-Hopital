<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

return [
    // Active la sauvegarde de chaque nuit et le test de restauration du dimanche.
    'active' => (bool) env('SAUVEGARDE_ACTIVE', false),

    // Chiffre chaque fichier. À garder aussi hors du serveur : sans lui, rien n'est récupérable.
    'mot_de_passe' => env('SAUVEGARDE_MOT_DE_PASSE'),

    // Disque hors du serveur (config/filesystems.php), par exemple « s3 ».
    'disque_distant' => env('SAUVEGARDE_DISQUE'),

    'jours_locaux' => (int) env('SAUVEGARDE_JOURS_LOCAUX', 7),
    'jours_distants' => (int) env('SAUVEGARDE_JOURS_DISTANTS', 30),
];
