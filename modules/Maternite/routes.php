<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Support\Facades\Route;
use Modules\Maternite\Http\GrossesseController;

Route::prefix('maternite')->name('maternite.')->group(function () {
    Route::middleware('role:Médecin|Infirmier')->group(function () {
        Route::get('nouvelle', [GrossesseController::class, 'create'])->name('create');
        Route::post('/', [GrossesseController::class, 'store'])->name('store');
        Route::put('{grossesse}', [GrossesseController::class, 'update'])->name('update');
        Route::post('{grossesse}/visites', [GrossesseController::class, 'visite'])->name('visite');
        Route::post('{grossesse}/accouchement', [GrossesseController::class, 'accoucher'])->name('accoucher');
        Route::post('{grossesse}/fin', [GrossesseController::class, 'clore'])->name('clore');
    });
    Route::middleware('role:SuperAdmin|Admin|Médecin|Infirmier')->group(function () {
        Route::get('/', [GrossesseController::class, 'index'])->name('index');
        Route::get('{grossesse}', [GrossesseController::class, 'show'])->name('show')->whereNumber('grossesse');
    });
});
