<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Support\Facades\Route;
use Modules\Groupe\Http\GroupeController;

Route::get('groupe', [GroupeController::class, 'tableau'])->name('groupe.tableau');

Route::prefix('platform/groupes')->name('platform.groupes.')->middleware('role:SuperAdmin')->group(function () {
    Route::get('/', [GroupeController::class, 'index'])->name('index');
    Route::post('/', [GroupeController::class, 'store'])->name('store');
    Route::get('{groupe}', [GroupeController::class, 'show'])->name('show');
    Route::put('{groupe}', [GroupeController::class, 'update'])->name('update');
    Route::delete('{groupe}', [GroupeController::class, 'destroy'])->name('destroy');
});
