<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use App\Droits\Acces;
use Illuminate\Support\Facades\Route;
use Modules\Admissions\Http\VisiteController;

Acces::ressource('admissions', VisiteController::class, 'ADMISSIONS', ['index', 'create', 'store', 'show', 'update'], ['admissions' => 'visite']);
Route::post('admissions/{visite}/sortie', [VisiteController::class, 'sortie'])->name('admissions.sortie')->middleware('can:ADMISSIONS:DISCHARGE');
Route::patch('admissions/{visite}/annuler', [VisiteController::class, 'annuler'])->name('admissions.annuler')->middleware('can:ADMISSIONS:DELETE');
