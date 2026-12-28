<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Support\Facades\Route;
use Modules\Rapports\Http\RapportController;
use Modules\Rapports\Http\RapportMedicalController;

Route::get('rapports', [RapportController::class, 'index'])->name('rapports.index')->middleware('can:RAPPORTS:READ');
Route::get('rapports/export', [RapportController::class, 'export'])->name('rapports.export')->middleware('can:RAPPORTS:EXPORT');

Route::get('rapports/medicaux', [RapportMedicalController::class, 'index'])->name('rapports.medicaux.index')->middleware('can:RAPPORTS_MEDICAUX:READ');
Route::get('rapports/medicaux/{rapport}', [RapportMedicalController::class, 'show'])->name('rapports.medicaux.show')->middleware('can:RAPPORTS_MEDICAUX:READ');
Route::get('rapports/medicaux/{rapport}/excel', [RapportMedicalController::class, 'excel'])->name('rapports.medicaux.excel')->middleware('can:RAPPORTS_MEDICAUX:EXPORT');
Route::get('rapports/medicaux/{rapport}/pdf', [RapportMedicalController::class, 'pdf'])->name('rapports.medicaux.pdf')->middleware('can:RAPPORTS_MEDICAUX:EXPORT');
