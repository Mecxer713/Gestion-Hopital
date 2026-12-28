<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Support\Facades\Route;
use Modules\Echanges\Http\FhirController;

Route::prefix('fhir')->name('fhir.')->middleware('throttle:120,1,fhir')->group(function () {
    Route::get('metadata', [FhirController::class, 'metadata'])->name('metadata');
    Route::get('{type}', [FhirController::class, 'chercher'])->name('chercher')->whereAlpha('type');
    Route::get('{type}/{id}', [FhirController::class, 'lire'])->name('lire')->whereAlpha('type');
});
