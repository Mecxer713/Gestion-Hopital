<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Support\Facades\Route;
use Modules\Hospitalisation\Http\ChambreController;
use Modules\Hospitalisation\Http\HebergementController;

Route::middleware('role:SuperAdmin|Admin|Médecin|Infirmier|Réceptionniste')->group(function () {
    Route::resource('chambres', ChambreController::class)->except('show');
    Route::resource('hebergements', HebergementController::class)->except('show');
    Route::patch('hebergements/{hebergement}/sortie', [HebergementController::class, 'sortie'])->name('hebergements.sortie');
});
Route::post('hebergements/{hebergement}/facturer', [HebergementController::class, 'facturer'])->name('hebergements.facturer')
    ->middleware('role:SuperAdmin|Admin|Comptable|Réceptionniste');
