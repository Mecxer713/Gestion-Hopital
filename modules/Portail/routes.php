<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Support\Facades\Route;
use Modules\Portail\Http\LienController;

Route::middleware('role:SuperAdmin|Admin|Médecin|Comptable|Réceptionniste')->group(function () {
    Route::get('liens-patient/{patient}', [LienController::class, 'index'])->name('liens.index');
    Route::post('liens-patient/{patient}', [LienController::class, 'store'])->name('liens.store');
    Route::delete('liens-patient/{lien}', [LienController::class, 'destroy'])->name('liens.destroy');
});
