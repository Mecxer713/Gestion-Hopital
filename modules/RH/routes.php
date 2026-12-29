<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use App\Droits\Acces;
use Illuminate\Support\Facades\Route;
use Modules\RH\Http\CongeController;
use Modules\RH\Http\ContratController;
use Modules\RH\Imports\ContratsImport;

Acces::import('contrats', ContratsImport::class, 'CONTRATS');
Acces::ressource('contrats', ContratController::class, 'CONTRATS', ['index', 'store', 'update', 'destroy'], ['contrats' => 'contrat']);

Route::get('conges', [CongeController::class, 'index'])->name('conges.index')->middleware('can:CONGES:READ_OWN');
Route::post('conges', [CongeController::class, 'store'])->name('conges.store')->middleware('can:CONGES:CREATE');
Route::patch('conges/{conge}', [CongeController::class, 'decider'])->name('conges.decider')->middleware('can:CONGES:VALIDATE');
Route::delete('conges/{conge}', [CongeController::class, 'annuler'])->name('conges.annuler')->middleware('can:CONGES:CREATE');
