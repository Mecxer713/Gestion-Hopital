<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Support\Facades\Route;
use Modules\Confidentialite\Http\AccesUrgenceController;
use Modules\Confidentialite\Http\ConfidentialiteController;

Route::get('confidentialite', [ConfidentialiteController::class, 'index'])->name('confidentialite.index')->middleware('can:ACCES:READ');
Route::get('patients/{patient}/confidentialite', [ConfidentialiteController::class, 'show'])->name('confidentialite.show')->middleware('can:CONSENTEMENTS:READ');
Route::post('patients/{patient}/consentements', [ConfidentialiteController::class, 'store'])->name('confidentialite.store')->middleware('can:CONSENTEMENTS:CREATE');
Route::get('patients/{patient}/copie', [ConfidentialiteController::class, 'copie'])->name('confidentialite.copie')->middleware('can:COPIE_DOSSIER:EXPORT');

Route::get('acces-urgence', [AccesUrgenceController::class, 'index'])->name('acces-urgence.index')->middleware('can:BRIS_DE_GLACE:READ');
Route::get('patients/{patient}/acces-urgence', [AccesUrgenceController::class, 'create'])->name('acces-urgence.create')->middleware('can:BRIS_DE_GLACE:CREATE');
Route::post('patients/{patient}/acces-urgence', [AccesUrgenceController::class, 'store'])->name('acces-urgence.store')->middleware('can:BRIS_DE_GLACE:CREATE');
