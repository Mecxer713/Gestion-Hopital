<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Support\Facades\Route;
use Modules\SoinsInfirmiers\Http\SoinController;

Route::get('soins', [SoinController::class, 'index'])->name('soins.index')->middleware('can:SOINS:READ');
Route::get('patients/{patient}/soins', [SoinController::class, 'show'])->name('soins.show')->middleware('can:SOINS:READ');
Route::post('patients/{patient}/soins', [SoinController::class, 'store'])->name('soins.store')->middleware('can:SOINS:CREATE');
Route::patch('soins/{soin}', [SoinController::class, 'executer'])->name('soins.executer')->middleware('can:SOINS:EXECUTE');
Route::delete('soins/{soin}', [SoinController::class, 'destroy'])->name('soins.destroy')->middleware('can:SOINS:DELETE');
Route::post('patients/{patient}/constantes', [SoinController::class, 'constantes'])->name('constantes.store')->middleware('can:CONSTANTES:CREATE');
