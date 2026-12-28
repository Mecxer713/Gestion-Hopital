<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Support\Facades\Route;
use Modules\Transferts\Http\TransfertController;

Route::middleware('role:SuperAdmin|Admin|Médecin|Infirmier')->group(function () {
    Route::get('transferts', [TransfertController::class, 'index'])->name('transferts.index');
    Route::get('transferts/{transfert}', [TransfertController::class, 'show'])->name('transferts.show')->whereNumber('transfert');
});

// Seul un médecin envoie un dossier ou y répond.
Route::middleware('role:Médecin')->group(function () {
    Route::get('transferts/patients/{patient}', [TransfertController::class, 'create'])->name('transferts.create');
    Route::post('transferts/patients/{patient}', [TransfertController::class, 'store'])->name('transferts.store');
    Route::post('transferts/{transfert}/accepter', [TransfertController::class, 'accepter'])->name('transferts.accepter');
    Route::post('transferts/{transfert}/refuser', [TransfertController::class, 'refuser'])->name('transferts.refuser');
    Route::post('transferts/{transfert}/annuler', [TransfertController::class, 'annuler'])->name('transferts.annuler');
});
