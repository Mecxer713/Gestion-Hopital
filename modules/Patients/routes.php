<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Support\Facades\Route;
use Modules\Patients\Http\PatientController;

// Suppression réservée aux administrateurs (dossier médical).
Route::middleware('role:SuperAdmin|Admin')->group(function () {
    Route::get('patients-qualite', [PatientController::class, 'qualite'])->name('patients.qualite');
    Route::post('patients-qualite/relier', [PatientController::class, 'relier'])->name('patients.relier');
    Route::post('patients/{patient}/fusionner', [PatientController::class, 'fusionner'])->name('patients.fusionner');
    Route::get('patients-export', [PatientController::class, 'export'])->name('patients.export');
    Route::resource('patients', PatientController::class)->only('destroy');
});

Route::middleware('role:SuperAdmin|Admin|Médecin|Infirmier|Réceptionniste|Comptable')->group(function () {
    Route::get('patients-recherche', [PatientController::class, 'recherche'])->name('patients.recherche');
    Route::resource('patients', PatientController::class)->except('destroy');
});
