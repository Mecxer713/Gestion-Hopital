<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::resource('agents', \App\Http\Controllers\AgentController::class);
    Route::resource('patients', \App\Http\Controllers\PatientController::class);
    Route::resource('fiches', \App\Http\Controllers\FicheController::class);
    Route::resource('consultations', \App\Http\Controllers\ConsultationController::class);
    Route::resource('ordonnances', \App\Http\Controllers\OrdonnanceController::class);
    Route::resource('produits', \App\Http\Controllers\ProduitController::class);
    Route::resource('commandes', \App\Http\Controllers\CommandeController::class);
    Route::resource('receptions', \App\Http\Controllers\ReceptionController::class);
    Route::resource('chambres', \App\Http\Controllers\ChambreController::class);
    Route::resource('hebergements', \App\Http\Controllers\HebergementController::class);
    Route::resource('fournisseurs', \App\Http\Controllers\FournisseurController::class);
});

require __DIR__.'/auth.php';
