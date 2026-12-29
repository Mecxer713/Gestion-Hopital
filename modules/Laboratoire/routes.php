<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use App\Droits\Acces;
use Illuminate\Support\Facades\Route;
use Modules\Laboratoire\Http\LaboController;
use Modules\Laboratoire\Http\ModeleExamenController;
use Modules\Laboratoire\Imports\ModelesImport;

Acces::ressource('labo', LaboController::class, 'LABO', ['index', 'create', 'store', 'edit', 'update', 'destroy'], exceptions: ['edit' => 'READ']);
Route::post('labo/{labo}/prelevement', [LaboController::class, 'prelever'])->name('labo.prelever')->middleware('can:LABO:SAMPLE');
Route::post('labo/{labo}/valider', [LaboController::class, 'valider'])->name('labo.valider')->middleware('can:LABO:VALIDATE');
Route::post('labo/{labo}/avenants', [LaboController::class, 'avenant'])->name('labo.avenant')->middleware('can:LABO:AMEND');
Route::get('labo/{labo}/pdf', [LaboController::class, 'pdf'])->name('labo.pdf')->middleware('can:LABO:PRINT');

Acces::import('modeles-examen', ModelesImport::class, 'MODELES_LABO');
Acces::ressource('modeles-examen', ModeleExamenController::class, 'MODELES_LABO', ['index', 'store', 'update', 'destroy'], ['modeles-examen' => 'modele']);
