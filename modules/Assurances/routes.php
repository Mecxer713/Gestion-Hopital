<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Support\Facades\Route;
use Modules\Assurances\Http\AssuranceController;
use Modules\Assurances\Http\TransmissionController;

Route::get('patients/{patient}/assurances', [AssuranceController::class, 'patient'])->name('assurances.patient')->middleware('can:PRISES_EN_CHARGE:READ');
Route::post('couvertures/{couverture}/verification', [AssuranceController::class, 'verifier'])->name('couvertures.verifier')->middleware('can:COUVERTURES:VALIDATE');
Route::post('patients/{patient}/prises-en-charge', [AssuranceController::class, 'demander'])->name('prises-en-charge.store')->middleware('can:PRISES_EN_CHARGE:CREATE');
Route::patch('prises-en-charge/{priseEnCharge}', [AssuranceController::class, 'repondre'])->name('prises-en-charge.repondre')->middleware('can:PRISES_EN_CHARGE:VALIDATE');
Route::delete('prises-en-charge/{priseEnCharge}', [AssuranceController::class, 'supprimer'])->name('prises-en-charge.destroy')->middleware('can:PRISES_EN_CHARGE:DELETE');

Route::get('assurances', [TransmissionController::class, 'index'])->name('assurances.index')->middleware('can:TRANSMISSIONS:READ');
Route::get('assurances/releves/{releve}', [TransmissionController::class, 'show'])->name('assurances.releve')->middleware('can:TRANSMISSIONS:READ');
Route::get('assurances/releves/{releve}/fichier/{format}', [TransmissionController::class, 'fichier'])->name('assurances.fichier')->where('format', 'csv|json')->middleware('can:TRANSMISSIONS:CREATE');
Route::post('assurances/releves/{releve}/transmettre', [TransmissionController::class, 'transmettre'])->name('assurances.transmettre')->middleware('can:TRANSMISSIONS:CREATE');
Route::post('assurances/releves/{releve}/rejets', [TransmissionController::class, 'rejeter'])->name('assurances.rejeter')->middleware('can:TRANSMISSIONS:UPDATE');
Route::patch('assurances/rejets/{rejet}', [TransmissionController::class, 'resoudre'])->name('assurances.resoudre')->middleware('can:TRANSMISSIONS:UPDATE');
Route::put('assurances/payeurs/{entreprise}/connexion', [TransmissionController::class, 'connecter'])->name('assurances.connecter')->middleware('can:TRANSMISSIONS:CONFIGURE');
