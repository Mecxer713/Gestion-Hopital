<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Support\Facades\Route;
use Modules\Portail\Http\PortailController;

Route::prefix('d/{jeton}')->name('portail.')->where(['jeton' => '[A-Za-z0-9]{40}'])->middleware('throttle:30,1,lien-patient')->group(function () {
    Route::get('/', [PortailController::class, 'ouvrir'])->name('ouvrir');
    Route::post('/', [PortailController::class, 'verifier'])->name('verifier');
    Route::get('pdf', [PortailController::class, 'pdf'])->name('pdf');
    Route::post('paiement', [PortailController::class, 'payer'])->name('payer')->middleware('throttle:5,1,paiement-patient');
});
