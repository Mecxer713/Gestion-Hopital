<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use App\Droits\Acces;
use Illuminate\Support\Facades\Route;
use Modules\Patients\Http\PatientController;
use Modules\Patients\Imports\PatientsImport;

Route::middleware('can:PATIENTS:MERGE')->group(function () {
    Route::get('patients-qualite', [PatientController::class, 'qualite'])->name('patients.qualite');
    Route::post('patients-qualite/relier', [PatientController::class, 'relier'])->name('patients.relier');
    Route::post('patients/{patient}/fusionner', [PatientController::class, 'fusionner'])->name('patients.fusionner');
});
Route::get('patients-export', [PatientController::class, 'export'])->name('patients.export')->middleware('can:PATIENTS:EXPORT');
Route::get('patients-recherche', [PatientController::class, 'recherche'])->name('patients.recherche')->middleware('can:PATIENTS:READ');
Route::put('patients/{patient}/antecedents', [PatientController::class, 'antecedents'])->name('patients.antecedents')->middleware('can:ANTECEDENTS:UPDATE');
Acces::import('patients', PatientsImport::class, 'PATIENTS');
Acces::ressource('patients', PatientController::class, 'PATIENTS', ['index', 'create', 'store', 'show', 'edit', 'update', 'destroy']);
