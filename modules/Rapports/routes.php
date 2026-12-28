<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Support\Facades\Route;
use Modules\Rapports\Http\RapportController;

Route::middleware('role:SuperAdmin|Admin|Comptable')->group(function () {
    Route::get('rapports', [RapportController::class, 'index'])->name('rapports.index');
    Route::get('rapports/export', [RapportController::class, 'export'])->name('rapports.export');
});
