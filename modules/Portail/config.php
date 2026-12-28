<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

return [
    'jours' => (int) env('PORTAIL_JOURS', 7), // durée de vie d'un lien
    'essais' => 5, // réponses fausses avant blocage du lien
    'minutes' => 20, // durée d'une visite après vérification
];
