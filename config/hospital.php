<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

return [
    /*
    | Inscription publique. Désactivée par défaut : les comptes du personnel
    | sont créés par l'administrateur de l'hôpital (module Agents).
    */
    'registration_enabled' => (bool) env('REGISTRATION_ENABLED', false),

    /*
    | Mot de passe des comptes administrateurs créés par le seeder hors
    | environnement local. S'il est vide, un mot de passe aléatoire est
    | généré et affiché une seule fois dans la console.
    */
    'seed_admin_password' => env('SEED_ADMIN_PASSWORD'),
];
