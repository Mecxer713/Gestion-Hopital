<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

/*
| Envoi des SMS. Sans SMS_DRIVER, aucun SMS ne part.
|   log  : écrit le message dans le journal, pour essayer
|   http : appelle l'API du fournisseur en POST JSON, avec le jeton en « Bearer »
| Les noms des champs varient d'un fournisseur à l'autre, d'où SMS_CHAMP_*.
*/

return [
    'driver' => env('SMS_DRIVER'),
    'url' => env('SMS_URL'),
    'jeton' => env('SMS_JETON'),
    'expediteur' => env('SMS_EXPEDITEUR'),
    'champs' => [
        'destinataire' => env('SMS_CHAMP_DESTINATAIRE', 'to'),
        'message' => env('SMS_CHAMP_MESSAGE', 'message'),
        'expediteur' => env('SMS_CHAMP_EXPEDITEUR', 'from'),
    ],
    // Indicatif ajouté aux numéros locaux : 0991234567 devient +243991234567.
    'indicatif' => env('SMS_INDICATIF', '243'),
    // Le rappel part ce nombre d'heures avant le rendez-vous.
    'heures_avant' => (int) env('SMS_HEURES_AVANT', 24),
];
