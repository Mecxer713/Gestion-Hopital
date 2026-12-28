<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use App\Droits\Acces;
use Illuminate\Support\Facades\Route;
use Modules\Impression\Http\EtiquetteController;
use Modules\Impression\Http\ImprimanteController;
use Modules\Impression\Http\ImprimerController;
use Modules\Impression\Http\PosteController;

Acces::ressource('etiquettes', EtiquetteController::class, 'ETIQUETTES', ['index', 'store', 'edit', 'update', 'destroy'], ['etiquettes' => 'etiquette']);
Route::get('etiquettes/{etiquette}/essai', [EtiquetteController::class, 'essai'])->name('etiquettes.essai')->middleware('can:ETIQUETTES:READ');

Acces::ressource('imprimantes', ImprimanteController::class, 'IMPRIMANTES', ['index', 'store', 'update', 'destroy'], ['imprimantes' => 'imprimante']);
Route::put('imprimantes/affectations', [ImprimanteController::class, 'affecter'])->name('imprimantes.affecter')->middleware('can:IMPRIMANTES:UPDATE');
Route::post('imprimantes/{imprimante}/essai', [ImprimanteController::class, 'essai'])->name('imprimantes.essai')->middleware('can:IMPRIMANTES:UPDATE');
Route::post('postes', [PosteController::class, 'store'])->name('postes.store')->middleware('can:IMPRIMANTES:CREATE');
Route::put('postes/{poste}', [PosteController::class, 'update'])->name('postes.update')->middleware('can:IMPRIMANTES:UPDATE');
Route::delete('postes/{poste}', [PosteController::class, 'destroy'])->name('postes.destroy')->middleware('can:IMPRIMANTES:DELETE');

Route::middleware('can:ETIQUETTES:PRINT')->group(function () {
    Route::get('mon-poste', [PosteController::class, 'choisir'])->name('postes.choisir');
    Route::post('mon-poste', [PosteController::class, 'definir'])->name('postes.definir');
    Route::get('imprimer/etiquettes/{type}/{sujet}', [ImprimerController::class, 'etiquettes'])->name('imprimer.etiquettes')->where(['type' => '[a-z_]+', 'sujet' => '[0-9]{1,18}']);
    Route::post('imprimer/etiquettes/{type}/{sujet}', [ImprimerController::class, 'envoyerEtiquettes'])->name('imprimer.etiquettes.envoyer')->where(['type' => '[a-z_]+', 'sujet' => '[0-9]{1,18}']);
    Route::get('imprimer/documents/{type}/{sujet}', [ImprimerController::class, 'document'])->name('imprimer.document')->where(['type' => '[a-z_]+', 'sujet' => '[0-9]{1,18}']);
    Route::post('imprimer/documents/{type}/{sujet}', [ImprimerController::class, 'envoyerDocument'])->name('imprimer.document.envoyer')->where(['type' => '[a-z_]+', 'sujet' => '[0-9]{1,18}']);
});
