<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Support\Facades\Route;
use Modules\Urgences\Http\PassageController;

Route::prefix('urgences')->name('urgences.')->controller(PassageController::class)->group(function () {
    Route::get('/', 'index')->name('index')->middleware('can:URGENCES:READ');
    Route::post('/', 'store')->name('store')->middleware('can:URGENCES:CREATE');
    Route::get('ecran', 'ecran')->name('ecran')->middleware('can:URGENCES:READ');
    Route::get('{passage}', 'show')->name('show')->whereNumber('passage')->middleware('can:URGENCES:READ');
    Route::put('{passage}/patient', 'identifier')->name('identifier')->middleware('can:URGENCES:CREATE');
    Route::post('{passage}/appel', 'appeler')->name('appeler')->middleware('can:URGENCES:CALL');
    Route::put('{passage}/tri', 'trier')->name('trier')->middleware('can:URGENCES:UPDATE');
    Route::post('{passage}/prise-en-charge', 'prendreEnCharge')->name('prendre')->middleware('can:URGENCES:UPDATE');
    Route::post('{passage}/sortie', 'terminer')->name('terminer')->middleware('can:URGENCES:VALIDATE');
});
