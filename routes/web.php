<?php

use App\Http\Controllers\ProfileController;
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

// Licence (accessible sans check.license pour pouvoir activer)
Route::middleware(['auth'])->group(function () {
    Route::get('/license', [\App\Http\Controllers\LicenseController::class, 'index'])->name('license.index');
    Route::post('/license/activate', [\App\Http\Controllers\LicenseController::class, 'activate'])->name('license.activate');
});

Route::middleware(['auth', 'check.license'])->group(function () {

    // ─── Profil ────────────────────────────────────────────────────────────────
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile/avatar', [ProfileController::class, 'destroyAvatar'])->name('profile.avatar.destroy');

    // --- Settings (Hôpital) ---
    Route::get('/settings', [\App\Http\Controllers\SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings/general', [\App\Http\Controllers\SettingController::class, 'updateGeneral'])->name('settings.general.update');
    Route::post('/settings/financial', [\App\Http\Controllers\SettingController::class, 'updateFinancial'])->name('settings.financial.update');
    Route::post('/settings/fiscal', [\App\Http\Controllers\SettingController::class, 'updateFiscal'])->name('settings.fiscal.update');
    Route::post('/settings/legal', [\App\Http\Controllers\SettingController::class, 'updateLegal'])->name('settings.legal.update');
    Route::post('/settings/bank', [\App\Http\Controllers\SettingController::class, 'updateBank'])->name('settings.bank.update');
    Route::post('/settings/document', [\App\Http\Controllers\SettingController::class, 'updateDocument'])->name('settings.document.update');
    Route::post('/settings/logo', [\App\Http\Controllers\SettingController::class, 'uploadLogo'])->name('settings.logo.upload');
    Route::delete('/settings/logo', [\App\Http\Controllers\SettingController::class, 'deleteLogo'])->name('settings.logo.delete');

    // ─── Hôpital : mise à jour infos + logo (Admin + SuperAdmin) ───────────────
    Route::post('/hospital/update', [\App\Http\Controllers\PlatformController::class, 'updateHospital'])->name('hospital.update');
    Route::delete('/hospital/logo', [\App\Http\Controllers\PlatformController::class, 'destroyLogo'])->name('hospital.logo.destroy');

    // ─── Agents ────────────────────────────────────────────────────────────────
    Route::resource('agents', \App\Http\Controllers\AgentController::class)
        ->middleware('role:SuperAdmin|Admin');

    // ─── Plateforme (SuperAdmin) ────────────────────────────────────────────────
    Route::prefix('platform')->name('platform.')->middleware('role:SuperAdmin')->group(function () {
        Route::get('hospitals', [\App\Http\Controllers\PlatformController::class, 'index'])
            ->name('hospitals.index');
        Route::post('hospitals', [\App\Http\Controllers\PlatformController::class, 'storeHospital'])
            ->name('hospitals.store');
        Route::post('hospitals/{hospital}/license', [\App\Http\Controllers\PlatformController::class, 'generateLicense'])
            ->name('hospitals.license');
            
        // Gestion Globale des Licences
        Route::get('licenses', [\App\Http\Controllers\Platform\LicenseManagerController::class, 'index'])->name('licenses.index');
        Route::post('licenses', [\App\Http\Controllers\Platform\LicenseManagerController::class, 'store'])->name('licenses.store');
        Route::put('licenses/{license}/revoke', [\App\Http\Controllers\Platform\LicenseManagerController::class, 'revoke'])->name('licenses.revoke');
        Route::put('licenses/{license}/renew', [\App\Http\Controllers\Platform\LicenseManagerController::class, 'renew'])->name('licenses.renew');
            
        // Changement de contexte
        Route::post('tenant/switch', [\App\Http\Controllers\TenantSwitchController::class, 'switch'])
            ->name('tenant.switch');
    });

    // ─── Gestion Utilisateurs (SuperAdmin: tous hôpitaux / Admin: son hôpital) ──
    Route::prefix('platform')->name('platform.')->middleware('role:SuperAdmin|Admin')->group(function () {
        Route::get('users', [\App\Http\Controllers\PlatformController::class, 'users'])
            ->name('users.index');
        Route::put('users/{user}/role', [\App\Http\Controllers\PlatformController::class, 'updateUserRole'])
            ->name('users.role');
    });

    // ─── Audit Logs ────────────────────────────────────────────────────────────
    Route::get('audit-logs', [\App\Http\Controllers\AuditLogController::class, 'index'])
        ->name('audit-logs.index')
        ->middleware('role:SuperAdmin|Admin');

    // ─── Agenda / Calendrier ───────────────────────────────────────────────────
    Route::prefix('rendezvous')->name('rendezvous.')->group(function () {
        Route::get('/',                 [\App\Http\Controllers\RendezVousController::class, 'index'])->name('index');
        Route::get('/events',           [\App\Http\Controllers\RendezVousController::class, 'events'])->name('events');       // AJAX
        Route::get('/notifications',    [\App\Http\Controllers\RendezVousController::class, 'notifications'])->name('notifications'); // AJAX
        Route::get('/create',           [\App\Http\Controllers\RendezVousController::class, 'create'])->name('create');
        Route::post('/',                [\App\Http\Controllers\RendezVousController::class, 'store'])->name('store');
        Route::get('/{rendezvou}',      [\App\Http\Controllers\RendezVousController::class, 'show'])->name('show');
        Route::put('/{rendezvou}',      [\App\Http\Controllers\RendezVousController::class, 'update'])->name('update');
        Route::patch('/{rendezvou}/status', [\App\Http\Controllers\RendezVousController::class, 'updateStatus'])->name('status');
        Route::patch('/{rendezvou}/move',   [\App\Http\Controllers\RendezVousController::class, 'move'])->name('move');
        Route::post('/{rendezvou}/remind',  [\App\Http\Controllers\RendezVousController::class, 'sendReminder'])->name('remind');
        Route::post('/{rendezvou}/arrive',  [\App\Http\Controllers\RendezVousController::class, 'markArrived'])->name('arrive');
        Route::delete('/{rendezvou}',   [\App\Http\Controllers\RendezVousController::class, 'destroy'])->name('destroy');
    });

    // ─── Patients ──────────────────────────────────────────────────────────────
    Route::resource('patients', \App\Http\Controllers\PatientController::class)
        ->middleware('role:SuperAdmin|Admin|Médecin|Infirmier|Réceptionniste|Comptable');
    Route::get('patients-export', [\App\Http\Controllers\PatientController::class, 'export'])
        ->name('patients.export')
        ->middleware('role:SuperAdmin|Admin');

    // ─── Médical ───────────────────────────────────────────────────────────────
    Route::resource('fiches', \App\Http\Controllers\FicheController::class)
        ->middleware('role:SuperAdmin|Admin|Médecin|Infirmier');
    Route::resource('consultations', \App\Http\Controllers\ConsultationController::class)
        ->middleware('role:SuperAdmin|Admin|Médecin|Infirmier');
    Route::resource('ordonnances', \App\Http\Controllers\OrdonnanceController::class)
        ->middleware('role:SuperAdmin|Admin|Médecin|Infirmier');
    Route::get('ordonnances/{ordonnance}/pdf', [\App\Http\Controllers\OrdonnanceController::class, 'generatePdf'])
        ->name('ordonnances.pdf')
        ->middleware('role:SuperAdmin|Admin|Médecin|Infirmier');

    // ─── Laboratoire ───────────────────────────────────────────────────────────
    Route::resource('labo', \App\Http\Controllers\LaboController::class)
        ->middleware('role:SuperAdmin|Admin|Médecin|Infirmier');

    // ─── Pharmacie & Stocks ────────────────────────────────────────────────────
    Route::resource('produits', \App\Http\Controllers\ProduitController::class)
        ->middleware('role:SuperAdmin|Admin');
    Route::resource('commandes', \App\Http\Controllers\CommandeController::class)
        ->middleware('role:SuperAdmin|Admin');
    Route::resource('receptions', \App\Http\Controllers\ReceptionController::class)
        ->middleware('role:SuperAdmin|Admin');
    Route::resource('fournisseurs', \App\Http\Controllers\FournisseurController::class)
        ->middleware('role:SuperAdmin|Admin');

    // ─── Hébergement ───────────────────────────────────────────────────────────
    Route::resource('chambres', \App\Http\Controllers\ChambreController::class)
        ->middleware('role:SuperAdmin|Admin|Médecin|Infirmier|Réceptionniste');
    Route::resource('hebergements', \App\Http\Controllers\HebergementController::class)
        ->middleware('role:SuperAdmin|Admin|Médecin|Infirmier|Réceptionniste');

    // ─── Finances ──────────────────────────────────────────────────────────────
    Route::resource('factures', \App\Http\Controllers\FactureController::class)
        ->middleware('role:SuperAdmin|Admin|Comptable|Réceptionniste');
    Route::get('factures/{facture}/pdf', [\App\Http\Controllers\FactureController::class, 'generatePdf'])
        ->name('factures.pdf')
        ->middleware('role:SuperAdmin|Admin|Comptable|Réceptionniste');
    Route::get('factures-export', [\App\Http\Controllers\FactureController::class, 'export'])
        ->name('factures.export')
        ->middleware('role:SuperAdmin|Admin|Comptable');
    // Paiement Routes
    Route::get('/factures/{facture}/checkout', [\App\Http\Controllers\PaymentController::class, 'checkout'])->name('factures.checkout');
    Route::post('/factures/{facture}/checkout', [\App\Http\Controllers\PaymentController::class, 'process'])->name('factures.checkout.process');
    Route::get('/factures/{facture}/payment/success', [\App\Http\Controllers\PaymentController::class, 'success'])->name('factures.payment.success');
    Route::get('/factures/{facture}/payment/cancel', [\App\Http\Controllers\PaymentController::class, 'cancel'])->name('factures.payment.cancel');
});

require __DIR__.'/auth.php';
