<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Support\Facades\Route;
use Modules\Maternite\Http\GrossesseController;

Route::prefix('maternite')->name('maternite.')->controller(GrossesseController::class)->group(function () {
    Route::get('/', 'index')->name('index')->middleware('can:MATERNITE:READ');
    Route::get('nouvelle', 'create')->name('create')->middleware('can:MATERNITE:CREATE');
    Route::post('/', 'store')->name('store')->middleware('can:MATERNITE:CREATE');
    Route::get('{grossesse}', 'show')->name('show')->whereNumber('grossesse')->middleware('can:MATERNITE:READ');
    Route::put('{grossesse}', 'update')->name('update')->middleware('can:MATERNITE:UPDATE');
    Route::post('{grossesse}/visites', 'visite')->name('visite')->middleware('can:MATERNITE:UPDATE');
    Route::post('{grossesse}/accouchement', 'accoucher')->name('accoucher')->middleware('can:MATERNITE:VALIDATE');
    Route::post('{grossesse}/fin', 'clore')->name('clore')->middleware('can:MATERNITE:VALIDATE');
});
