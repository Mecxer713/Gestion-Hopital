<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Support\Facades\Route;
use Modules\Urgences\Http\PassageController;

Route::prefix('urgences')->name('urgences.')->group(function () {
    Route::middleware('role:SuperAdmin|Admin|Médecin|Infirmier|Réceptionniste')->group(function () {
        Route::get('/', [PassageController::class, 'index'])->name('index');
        Route::post('/', [PassageController::class, 'store'])->name('store');
        Route::get('ecran', [PassageController::class, 'ecran'])->name('ecran');
        Route::get('{passage}', [PassageController::class, 'show'])->name('show')->whereNumber('passage');
        Route::put('{passage}/patient', [PassageController::class, 'identifier'])->name('identifier');
        Route::post('{passage}/appel', [PassageController::class, 'appeler'])->name('appeler');
    });
    Route::middleware('role:Médecin|Infirmier')->group(function () {
        Route::put('{passage}/tri', [PassageController::class, 'trier'])->name('trier');
        Route::post('{passage}/prise-en-charge', [PassageController::class, 'prendreEnCharge'])->name('prendre');
        Route::post('{passage}/sortie', [PassageController::class, 'terminer'])->name('terminer');
    });
});
