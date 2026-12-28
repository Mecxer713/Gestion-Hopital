<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use App\Droits\Acces;
use Illuminate\Support\Facades\Route;
use Modules\Formulaires\Http\FichePatientController;
use Modules\Formulaires\Http\FormulaireController;

Acces::ressource('formulaires', FormulaireController::class, 'FORMULAIRES', ['index', 'create', 'store', 'edit', 'update', 'destroy'], ['formulaires' => 'formulaire']);
Route::post('formulaires/{formulaire}/standard', [FormulaireController::class, 'retablir'])->name('formulaires.retablir')->middleware('can:FORMULAIRES:UPDATE');

Route::get('patients/{patient}/fiches', [FichePatientController::class, 'choisir'])->name('fiches-patient.choisir')->middleware('can:FICHES_PATIENT:CREATE');
Route::get('patients/{patient}/fiches/{formulaire}', [FichePatientController::class, 'create'])->name('fiches-patient.create')->middleware('can:FICHES_PATIENT:CREATE');
Route::post('patients/{patient}/fiches/{formulaire}', [FichePatientController::class, 'store'])->name('fiches-patient.store')->middleware('can:FICHES_PATIENT:CREATE');
Acces::ressource('fiches-patient', FichePatientController::class, 'FICHES_PATIENT', ['show', 'update', 'destroy'], ['fiches-patient' => 'fiche']);
Route::post('fiches-patient/{fiche}/valider', [FichePatientController::class, 'valider'])->name('fiches-patient.valider')->middleware('can:FICHES_PATIENT:VALIDATE');
Route::post('fiches-patient/{fiche}/avenants', [FichePatientController::class, 'avenant'])->name('fiches-patient.avenant')->middleware('can:FICHES_PATIENT:AMEND');
Route::get('fiches-patient/{fiche}/pdf', [FichePatientController::class, 'pdf'])->name('fiches-patient.pdf')->middleware('can:FICHES_PATIENT:PRINT');
