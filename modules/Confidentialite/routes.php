<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Support\Facades\Route;
use Modules\Confidentialite\Http\ConfidentialiteController;

Route::get('confidentialite', [ConfidentialiteController::class, 'index'])->name('confidentialite.index')->middleware('role:SuperAdmin|Admin');
Route::middleware('role:SuperAdmin|Admin|Médecin|Infirmier|Réceptionniste')->group(function () {
    Route::get('patients/{patient}/confidentialite', [ConfidentialiteController::class, 'show'])->name('confidentialite.show');
    Route::post('patients/{patient}/consentements', [ConfidentialiteController::class, 'store'])->name('confidentialite.store');
    Route::get('patients/{patient}/copie', [ConfidentialiteController::class, 'copie'])->name('confidentialite.copie');
});
