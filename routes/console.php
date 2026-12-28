<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Support\Facades\Schedule;

/*
| Tâches automatiques. Le serveur doit lancer chaque minute, par cron :
|   * * * * * cd /chemin/du/projet && php artisan schedule:run >> /dev/null 2>&1
*/

// En journée seulement : personne ne veut un SMS à 3 heures du matin.
Schedule::command('rendezvous:rappels')->everyFifteenMinutes()->between('7:00', '20:00')->withoutOverlapping();

Schedule::command('sauvegarde:base')->dailyAt('02:00')->withoutOverlapping()->when(fn () => config('sauvegarde.active'));
Schedule::command('sauvegarde:tester')->weeklyOn(0, '03:30')->withoutOverlapping()->when(fn () => config('sauvegarde.active'));
