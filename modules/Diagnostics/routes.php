<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Support\Facades\Route;
use Modules\Diagnostics\Http\CatalogueController;
use Modules\Diagnostics\Http\DiagnosticController;

Route::middleware('role:SuperAdmin|Admin|Médecin|Infirmier')->group(function () {
    Route::get('diagnostics/codes', [DiagnosticController::class, 'codes'])->name('diagnostics.codes');
    Route::get('diagnostics/rapport', [DiagnosticController::class, 'rapport'])->name('diagnostics.rapport');
    Route::get('diagnostics/rapport/export', [DiagnosticController::class, 'export'])->name('diagnostics.rapport.export');
    Route::get('diagnostics', [DiagnosticController::class, 'index'])->name('diagnostics.index');
});

// Un diagnostic est posé, confirmé ou retiré par un médecin.
Route::middleware('role:Médecin')->group(function () {
    Route::get('diagnostics/create', [DiagnosticController::class, 'create'])->name('diagnostics.create');
    Route::post('diagnostics', [DiagnosticController::class, 'store'])->name('diagnostics.store');
    Route::patch('diagnostics/{diagnostic}/confirmer', [DiagnosticController::class, 'confirmer'])->name('diagnostics.confirmer');
    Route::delete('diagnostics/{diagnostic}', [DiagnosticController::class, 'destroy'])->name('diagnostics.destroy');
});

Route::middleware('role:SuperAdmin|Admin')->prefix('catalogue-diagnostics')->name('diagnostics.catalogue')->group(function () {
    Route::get('/', [CatalogueController::class, 'index']);
    Route::post('import', [CatalogueController::class, 'importer'])->name('.importer');
    Route::post('depart', [CatalogueController::class, 'depart'])->name('.depart');
    Route::put('{code}', [CatalogueController::class, 'update'])->name('.update')->whereNumber('code');
});
