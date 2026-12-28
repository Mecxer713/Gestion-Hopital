<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// Arrivées de patients : réservé au personnel de l'hôpital concerné.
Broadcast::channel('reception.{hospitalId}', function ($user, $hospitalId) {
    return (int) $user->proprietaite_id === (int) $hospitalId
        && $user->hasAnyRole(['Admin', 'Médecin', 'Infirmier', 'Réceptionniste']);
});

Broadcast::channel('medecin.{medecinId}', function ($user, $medecinId) {
    return (int) $user->id === (int) $medecinId;
});
