<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Support\Facades\Route;
use Modules\Administration\Http\LicenseController;

// Hors du contrôle de licence : c'est ici qu'un hôpital active la sienne.
Route::middleware(['auth', 'role:SuperAdmin|Admin'])->group(function () {
    Route::get('license', [LicenseController::class, 'index'])->name('license.index');
    Route::post('license/activate', [LicenseController::class, 'activate'])->name('license.activate');
});
