<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])
    ->middleware(['auth', 'verified', 'check.license'])
    ->name('dashboard');

Route::get('/search', [\App\Http\Controllers\SearchController::class, 'index'])
    ->middleware(['auth', 'check.license'])
    ->name('search');

Route::get('/license-error', function () {
    return Inertia::render('LicenseError');
})->name('license.error');

Route::middleware(['auth'])->group(function () {
    Route::get('/license', [\App\Http\Controllers\LicenseController::class, 'index'])->name('license.index');
    Route::post('/license/activate', [\App\Http\Controllers\LicenseController::class, 'activate'])->name('license.activate');
});

Route::middleware(['auth', 'check.license'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile/avatar', [ProfileController::class, 'destroyAvatar'])->name('profile.avatar.destroy');

    Route::resource('agents', \App\Http\Controllers\AgentController::class)->middleware('role:SuperAdmin|Admin');
    
    // Plateforme (SuperAdmin)
    Route::get('platform/hospitals', [\App\Http\Controllers\PlatformController::class, 'index'])->name('platform.hospitals.index')->middleware('role:SuperAdmin');
    Route::post('platform/hospitals/{hospital}/license', [\App\Http\Controllers\PlatformController::class, 'generateLicense'])->name('platform.hospitals.license')->middleware('role:SuperAdmin');
    
    // Audit Logs
    Route::get('audit-logs', [\App\Http\Controllers\AuditLogController::class, 'index'])->name('audit-logs.index')->middleware('role:SuperAdmin|Admin');
    
    // Agenda
    Route::resource('rendezvous', \App\Http\Controllers\RendezVousController::class);
    
    // Patients (Accueil) - Accessible à presque tout le monde
    Route::resource('patients', \App\Http\Controllers\PatientController::class)
        ->middleware('role:SuperAdmin|Admin|Médecin|Infirmier|Réceptionniste|Comptable');
    
    // Médical (Dossiers, Consultations, Ordonnances)
    Route::resource('fiches', \App\Http\Controllers\FicheController::class)->middleware('role:SuperAdmin|Admin|Médecin|Infirmier');
    Route::resource('consultations', \App\Http\Controllers\ConsultationController::class)->middleware('role:SuperAdmin|Admin|Médecin|Infirmier');
    Route::resource('ordonnances', \App\Http\Controllers\OrdonnanceController::class)->middleware('role:SuperAdmin|Admin|Médecin|Infirmier');
    Route::get('ordonnances/{ordonnance}/pdf', [\App\Http\Controllers\OrdonnanceController::class, 'generatePdf'])->name('ordonnances.pdf')->middleware('role:SuperAdmin|Admin|Médecin|Infirmier');
    
    // Pharmacie & Stocks
    Route::resource('produits', \App\Http\Controllers\ProduitController::class)->middleware('role:SuperAdmin|Admin');
    Route::resource('commandes', \App\Http\Controllers\CommandeController::class)->middleware('role:SuperAdmin|Admin');
    Route::resource('receptions', \App\Http\Controllers\ReceptionController::class)->middleware('role:SuperAdmin|Admin');
    Route::resource('fournisseurs', \App\Http\Controllers\FournisseurController::class)->middleware('role:SuperAdmin|Admin');
    
    // Hébergement
    Route::resource('chambres', \App\Http\Controllers\ChambreController::class)->middleware('role:SuperAdmin|Admin|Médecin|Infirmier|Réceptionniste');
    Route::resource('hebergements', \App\Http\Controllers\HebergementController::class)->middleware('role:SuperAdmin|Admin|Médecin|Infirmier|Réceptionniste');
    
    // Finances
    Route::resource('factures', \App\Http\Controllers\FactureController::class)->middleware('role:SuperAdmin|Admin|Comptable|Réceptionniste');
    Route::get('factures/{facture}/pdf', [\App\Http\Controllers\FactureController::class, 'generatePdf'])->name('factures.pdf')->middleware('role:SuperAdmin|Admin|Comptable|Réceptionniste');
});

require __DIR__.'/auth.php';
