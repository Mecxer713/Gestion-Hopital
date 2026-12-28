<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Support\Facades\Route;
use Modules\Portail\Http\LienController;

Route::get('liens-patient/{patient}', [LienController::class, 'index'])->name('liens.index')->middleware('can:LIENS_PATIENT:READ');
Route::post('liens-patient/{patient}', [LienController::class, 'store'])->name('liens.store')->middleware('can:LIENS_PATIENT:CREATE');
Route::delete('liens-patient/{lien}', [LienController::class, 'destroy'])->name('liens.destroy')->middleware('can:LIENS_PATIENT:DELETE');
