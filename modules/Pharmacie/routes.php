<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Support\Facades\Route;
use Modules\Pharmacie\Http\DelivranceController;

Route::middleware('role:SuperAdmin|Admin|Pharmacien')->group(function () {
    Route::get('pharmacie', [DelivranceController::class, 'index'])->name('delivrances.index');
    Route::get('pharmacie/ordonnances/{ordonnance}', [DelivranceController::class, 'create'])->name('delivrances.create');
    Route::post('pharmacie/ordonnances/{ordonnance}', [DelivranceController::class, 'store'])->name('delivrances.store');
    Route::patch('delivrances/{delivrance}/annuler', [DelivranceController::class, 'annuler'])->name('delivrances.annuler');
});
