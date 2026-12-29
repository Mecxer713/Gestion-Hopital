<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Support\Facades\Route;
use Modules\Pharmacie\Http\DelivranceController;

Route::get('pharmacie', [DelivranceController::class, 'index'])->name('delivrances.index')->middleware('can:DELIVRANCES:READ');
Route::get('pharmacie/delivrances', [DelivranceController::class, 'historique'])->name('delivrances.historique')->middleware('can:DELIVRANCES:READ');
Route::get('pharmacie/ordonnances/{ordonnance}', [DelivranceController::class, 'create'])->name('delivrances.create')->middleware('can:DELIVRANCES:VALIDATE');
Route::post('pharmacie/ordonnances/{ordonnance}', [DelivranceController::class, 'store'])->name('delivrances.store')->middleware('can:DELIVRANCES:VALIDATE');
Route::patch('delivrances/{delivrance}/annuler', [DelivranceController::class, 'annuler'])->name('delivrances.annuler')->middleware('can:DELIVRANCES:DELETE');
