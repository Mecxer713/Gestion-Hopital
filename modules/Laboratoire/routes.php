<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Support\Facades\Route;
use Modules\Laboratoire\Http\LaboController;
use Modules\Laboratoire\Http\ModeleExamenController;

Route::middleware('role:SuperAdmin|Admin|Médecin|Infirmier')->group(function () {
    Route::resource('labo', LaboController::class)->except('show');
    Route::get('labo/{labo}/pdf', [LaboController::class, 'pdf'])->name('labo.pdf');
});
Route::resource('modeles-examen', ModeleExamenController::class)->only(['index', 'store', 'update', 'destroy'])
    ->parameters(['modeles-examen' => 'modele'])
    ->middleware('role:SuperAdmin|Admin|Médecin');
