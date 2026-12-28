<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Support\Facades\Route;
use Modules\Agenda\Http\GardeController;
use Modules\Agenda\Http\RendezVousController;

Route::prefix('rendezvous')->name('rendezvous.')->group(function () {
    // Interrogé par l'en-tête pour tous les rôles ; le contrôleur filtre.
    Route::get('/notifications', [RendezVousController::class, 'notifications'])->name('notifications');

    Route::middleware('role:SuperAdmin|Admin|Médecin|Infirmier|Réceptionniste')->group(function () {
        Route::get('/', [RendezVousController::class, 'index'])->name('index');
        Route::get('/events', [RendezVousController::class, 'events'])->name('events');
    });

    Route::middleware('role:SuperAdmin|Admin|Médecin|Réceptionniste')->group(function () {
        Route::get('/create', [RendezVousController::class, 'create'])->name('create');
        Route::post('/', [RendezVousController::class, 'store'])->name('store');
        Route::put('/{rendezvou}', [RendezVousController::class, 'update'])->name('update');
        Route::patch('/{rendezvou}/status', [RendezVousController::class, 'updateStatus'])->name('status');
        Route::patch('/{rendezvou}/move', [RendezVousController::class, 'move'])->name('move');
        Route::post('/{rendezvou}/remind', [RendezVousController::class, 'sendReminder'])->name('remind');
        Route::post('/{rendezvou}/arrive', [RendezVousController::class, 'markArrived'])->name('arrive');
        Route::delete('/{rendezvou}', [RendezVousController::class, 'destroy'])->name('destroy');
    });

    Route::get('/{rendezvou}', [RendezVousController::class, 'show'])->name('show')
        ->middleware('role:SuperAdmin|Admin|Médecin|Infirmier|Réceptionniste');
});

Route::get('gardes', [GardeController::class, 'index'])->name('gardes.index')
    ->middleware('role:SuperAdmin|Admin|Médecin|Infirmier|Réceptionniste|Pharmacien');
Route::resource('gardes', GardeController::class)->only(['store', 'destroy'])->middleware('role:SuperAdmin|Admin');
