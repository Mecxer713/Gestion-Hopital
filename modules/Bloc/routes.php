<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use App\Droits\Acces;
use Illuminate\Support\Facades\Route;
use Modules\Bloc\Http\InterventionController;
use Modules\Bloc\Http\SalleBlocController;

Acces::ressource('salles-bloc', SalleBlocController::class, 'SALLES_BLOC', ['index', 'store', 'update'], ['salles-bloc' => 'salle']);

Acces::ressource('bloc', InterventionController::class, 'BLOC', ['index', 'create', 'store', 'show', 'update'], ['bloc' => 'intervention']);
Route::post('bloc/{intervention}/controle/{phase}', [InterventionController::class, 'controler'])->name('bloc.controler')->where('phase', 'anesthesie|incision|sortie')->middleware('can:BLOC:CHECKLIST');
Route::post('bloc/{intervention}/commencer', [InterventionController::class, 'commencer'])->name('bloc.commencer')->middleware('can:BLOC:EXECUTE');
Route::post('bloc/{intervention}/terminer', [InterventionController::class, 'terminer'])->name('bloc.terminer')->middleware('can:BLOC:EXECUTE');
Route::post('bloc/{intervention}/valider', [InterventionController::class, 'valider'])->name('bloc.valider')->middleware('can:BLOC:VALIDATE');
Route::post('bloc/{intervention}/avenants', [InterventionController::class, 'avenant'])->name('bloc.avenant')->middleware('can:BLOC:AMEND');
Route::patch('bloc/{intervention}/annuler', [InterventionController::class, 'annuler'])->name('bloc.annuler')->middleware('can:BLOC:DELETE');
