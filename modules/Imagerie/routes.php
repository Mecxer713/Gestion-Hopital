<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use App\Droits\Acces;
use Illuminate\Support\Facades\Route;
use Modules\Imagerie\Http\ImagerieController;

Acces::ressource('imagerie', ImagerieController::class, 'IMAGERIE', ['index', 'create', 'store', 'show', 'destroy'], ['imagerie' => 'demande']);
Route::put('imagerie/{demande}/planification', [ImagerieController::class, 'planifier'])->name('imagerie.planifier')->middleware('can:IMAGERIE:SCHEDULE');
Route::post('imagerie/{demande}/images', [ImagerieController::class, 'ajouterImages'])->name('imagerie.images.store')->middleware('can:IMAGERIE:UPDATE');
Route::get('imagerie/{demande}/images/{image}', [ImagerieController::class, 'image'])->name('imagerie.images.show')->whereNumber('image')->middleware('can:IMAGERIE:READ');
Route::delete('imagerie/{demande}/images/{image}', [ImagerieController::class, 'retirerImage'])->name('imagerie.images.destroy')->whereNumber('image')->middleware('can:IMAGERIE:UPDATE');
Route::put('imagerie/{demande}/interpretation', [ImagerieController::class, 'interpreter'])->name('imagerie.interpreter')->middleware('can:IMAGERIE:VALIDATE');
Route::post('imagerie/{demande}/avenants', [ImagerieController::class, 'avenant'])->name('imagerie.avenant')->middleware('can:IMAGERIE:AMEND');
Route::get('imagerie/{demande}/pdf', [ImagerieController::class, 'pdf'])->name('imagerie.pdf')->middleware('can:IMAGERIE:PRINT');
