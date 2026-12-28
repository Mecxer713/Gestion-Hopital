<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use App\Droits\Acces;
use Illuminate\Support\Facades\Route;
use Modules\Soins\Http\ConsultationController;
use Modules\Soins\Http\FicheController;
use Modules\Soins\Http\OrdonnanceController;

// Une consultation s'ouvre aussi en lecture seule : la page grise la saisie sans le droit de modifier.
Acces::ressource('consultations', ConsultationController::class, 'DMI', ['index', 'create', 'store', 'edit', 'update', 'destroy'], exceptions: ['edit' => 'READ']);
Route::post('consultations/{consultation}/valider', [ConsultationController::class, 'valider'])->name('consultations.valider')->middleware('can:DMI:VALIDATE');
Route::post('consultations/{consultation}/avenants', [ConsultationController::class, 'avenant'])->name('consultations.avenant')->middleware('can:DMI:AMEND');

Acces::ressource('fiches', FicheController::class, 'CONSTANTES', ['index', 'create', 'store', 'edit', 'update', 'destroy'], ['fiches' => 'fiche']);
Route::post('fiches/{fiche}/valider', [FicheController::class, 'valider'])->name('fiches.valider')->middleware('can:CONSTANTES:VALIDATE');

Acces::ressource('ordonnances', OrdonnanceController::class, 'ORDONNANCES', ['index', 'create', 'store', 'edit', 'update', 'destroy']);
Route::post('ordonnances/{ordonnance}/valider', [OrdonnanceController::class, 'valider'])->name('ordonnances.valider')->middleware('can:ORDONNANCES:VALIDATE');
Route::get('ordonnances/{ordonnance}/pdf', [OrdonnanceController::class, 'generatePdf'])->name('ordonnances.pdf')->middleware('can:ORDONNANCES:PRINT');
