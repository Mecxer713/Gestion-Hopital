<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use App\Droits\Acces;
use Illuminate\Support\Facades\Route;
use Modules\Diagnostics\Http\CatalogueController;
use Modules\Diagnostics\Http\DiagnosticController;
use Modules\Diagnostics\Imports\CodesImport;

Route::get('diagnostics/codes', [DiagnosticController::class, 'codes'])->name('diagnostics.codes')->middleware('can:DIAGNOSTICS:READ');
Route::get('diagnostics/rapport', [DiagnosticController::class, 'rapport'])->name('diagnostics.rapport')->middleware('can:RAPPORT_SANITAIRE:READ');
Route::get('diagnostics/rapport/export', [DiagnosticController::class, 'export'])->name('diagnostics.rapport.export')->middleware('can:RAPPORT_SANITAIRE:EXPORT');
Acces::ressource('diagnostics', DiagnosticController::class, 'DIAGNOSTICS', ['index', 'create', 'store', 'destroy']);
Route::patch('diagnostics/{diagnostic}/confirmer', [DiagnosticController::class, 'confirmer'])->name('diagnostics.confirmer')->middleware('can:DIAGNOSTICS:VALIDATE');

Acces::import('codes-diagnostic', CodesImport::class, 'CODES_DIAGNOSTIC');
Route::prefix('catalogue-diagnostics')->name('diagnostics.catalogue')->group(function () {
    Route::get('/', [CatalogueController::class, 'index'])->middleware('can:CODES_DIAGNOSTIC:READ');
    Route::middleware('can:CODES_DIAGNOSTIC:UPDATE')->group(function () {
        Route::post('import', [CatalogueController::class, 'importer'])->name('.importer');
        Route::post('depart', [CatalogueController::class, 'depart'])->name('.depart');
        Route::put('{code}', [CatalogueController::class, 'update'])->name('.update')->whereNumber('code');
    });
});
