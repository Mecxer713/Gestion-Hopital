<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Support\Facades\Route;
use Modules\Imagerie\Http\ImagerieController;

Route::middleware('role:SuperAdmin|Admin|Médecin|Infirmier')->group(function () {
    Route::resource('imagerie', ImagerieController::class)->only(['index', 'create', 'store', 'show', 'destroy'])->parameters(['imagerie' => 'demande']);
    Route::post('imagerie/{demande}/images', [ImagerieController::class, 'ajouterImages'])->name('imagerie.images.store');
    Route::get('imagerie/{demande}/images/{image}', [ImagerieController::class, 'image'])->name('imagerie.images.show')->whereNumber('image');
    Route::delete('imagerie/{demande}/images/{image}', [ImagerieController::class, 'retirerImage'])->name('imagerie.images.destroy')->whereNumber('image');
    Route::put('imagerie/{demande}/interpretation', [ImagerieController::class, 'interpreter'])->name('imagerie.interpreter');
    Route::get('imagerie/{demande}/pdf', [ImagerieController::class, 'pdf'])->name('imagerie.pdf');
});
