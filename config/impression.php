<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

return [
    /*
     * Envoi direct aux imprimantes du réseau (étiqueteuses ZPL, imprimantes PDF, port 9100).
     * À activer seulement si le logiciel est installé dans l'hôpital, sur le même réseau que les imprimantes.
     */
    'reseau' => env('IMPRESSION_RESEAU', false),
];
