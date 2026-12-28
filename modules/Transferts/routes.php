<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Support\Facades\Route;
use Modules\Transferts\Http\TransfertController;

Route::get('transferts', [TransfertController::class, 'index'])->name('transferts.index')->middleware('can:TRANSFERTS:READ');
Route::get('transferts/{transfert}', [TransfertController::class, 'show'])->name('transferts.show')->whereNumber('transfert')->middleware('can:TRANSFERTS:READ');
Route::middleware('can:TRANSFERTS:CREATE')->group(function () {
    Route::get('transferts/patients/{patient}', [TransfertController::class, 'create'])->name('transferts.create');
    Route::post('transferts/patients/{patient}', [TransfertController::class, 'store'])->name('transferts.store');
    Route::post('transferts/{transfert}/annuler', [TransfertController::class, 'annuler'])->name('transferts.annuler');
});
Route::middleware('can:TRANSFERTS:VALIDATE')->group(function () {
    Route::post('transferts/{transfert}/accepter', [TransfertController::class, 'accepter'])->name('transferts.accepter');
    Route::post('transferts/{transfert}/refuser', [TransfertController::class, 'refuser'])->name('transferts.refuser');
});
