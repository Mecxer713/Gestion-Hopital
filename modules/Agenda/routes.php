<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use App\Droits\Acces;
use Illuminate\Support\Facades\Route;
use Modules\Agenda\Http\GardeController;
use Modules\Agenda\Http\RendezVousController;

Route::prefix('rendezvous')->name('rendezvous.')->controller(RendezVousController::class)->group(function () {
    // Interrogé par l'en-tête de toutes les pages ; le contrôleur filtre.
    Route::get('/notifications', 'notifications')->name('notifications');

    Route::get('/', 'index')->name('index')->middleware('can:RENDEZVOUS:READ');
    Route::get('/events', 'events')->name('events')->middleware('can:RENDEZVOUS:READ');
    Route::get('/create', 'create')->name('create')->middleware('can:RENDEZVOUS:CREATE');
    Route::post('/', 'store')->name('store')->middleware('can:RENDEZVOUS:CREATE');
    Route::get('/{rendezvou}', 'show')->name('show')->middleware('can:RENDEZVOUS:READ');
    Route::delete('/{rendezvou}', 'destroy')->name('destroy')->middleware('can:RENDEZVOUS:DELETE');
    Route::middleware('can:RENDEZVOUS:UPDATE')->group(function () {
        Route::put('/{rendezvou}', 'update')->name('update');
        Route::patch('/{rendezvou}/status', 'updateStatus')->name('status');
        Route::patch('/{rendezvou}/move', 'move')->name('move');
        Route::post('/{rendezvou}/remind', 'sendReminder')->name('remind');
        Route::post('/{rendezvou}/arrive', 'markArrived')->name('arrive');
    });
});

// Sans PLANNING:READ, le contrôleur ne montre que les lignes de la personne.
Route::get('gardes', [GardeController::class, 'index'])->name('gardes.index')->middleware('can:PLANNING:READ_OWN');
Acces::ressource('gardes', GardeController::class, 'PLANNING', ['store', 'destroy']);
Route::post('gardes/valider', [GardeController::class, 'valider'])->name('gardes.valider')->middleware('can:PLANNING:VALIDATE');
