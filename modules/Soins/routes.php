<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Support\Facades\Route;
use Modules\Soins\Http\ConsultationController;
use Modules\Soins\Http\FicheController;
use Modules\Soins\Http\OrdonnanceController;

Route::middleware('role:SuperAdmin|Admin|Médecin|Infirmier')->group(function () {
    Route::resource('fiches', FicheController::class)->parameters(['fiches' => 'fiche'])->except('show');
    Route::resource('consultations', ConsultationController::class)->except('show');
    Route::resource('ordonnances', OrdonnanceController::class)->except('show');
});
Route::get('ordonnances/{ordonnance}/pdf', [OrdonnanceController::class, 'generatePdf'])->name('ordonnances.pdf')
    ->middleware('role:SuperAdmin|Admin|Médecin|Infirmier|Pharmacien');
