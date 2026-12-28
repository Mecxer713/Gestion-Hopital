<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use App\Http\Controllers\CaisseController;
use App\Http\Controllers\DelivranceController;
use App\Http\Controllers\EntrepriseController;
use App\Http\Controllers\FactureController;
use App\Http\Controllers\GardeController;
use App\Http\Controllers\HebergementController;
use App\Http\Controllers\LaboController;
use App\Http\Controllers\ModeleExamenController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProduitController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RapportController;
use App\Http\Controllers\TarifController;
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
Route::middleware(['auth', 'role:SuperAdmin|Admin'])->group(function () {
    Route::get('/license', [\App\Http\Controllers\LicenseController::class, 'index'])->name('license.index');
    Route::post('/license/activate', [\App\Http\Controllers\LicenseController::class, 'activate'])->name('license.activate');
});

Route::middleware(['auth', 'check.license'])->group(function () {

    // ─── Profil ────────────────────────────────────────────────────────────────
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile/avatar', [ProfileController::class, 'destroyAvatar'])->name('profile.avatar.destroy');

    // --- Settings (Hôpital) ---
    Route::middleware('role:SuperAdmin|Admin')->group(function () {
        Route::get('/settings', [\App\Http\Controllers\SettingController::class, 'index'])->name('settings.index');
        Route::post('/settings/general', [\App\Http\Controllers\SettingController::class, 'updateGeneral'])->name('settings.general.update');
        Route::post('/settings/financial', [\App\Http\Controllers\SettingController::class, 'updateFinancial'])->name('settings.financial.update');
        Route::post('/settings/fiscal', [\App\Http\Controllers\SettingController::class, 'updateFiscal'])->name('settings.fiscal.update');
        Route::post('/settings/legal', [\App\Http\Controllers\SettingController::class, 'updateLegal'])->name('settings.legal.update');
        Route::post('/settings/bank', [\App\Http\Controllers\SettingController::class, 'updateBank'])->name('settings.bank.update');
        Route::post('/settings/document', [\App\Http\Controllers\SettingController::class, 'updateDocument'])->name('settings.document.update');
        Route::post('/settings/logo', [\App\Http\Controllers\SettingController::class, 'uploadLogo'])->name('settings.logo.upload');
        Route::delete('/settings/logo', [\App\Http\Controllers\SettingController::class, 'deleteLogo'])->name('settings.logo.delete');
    });

    // ─── Hôpital : mise à jour infos + logo (Admin + SuperAdmin) ───────────────
    Route::post('/hospital/update', [\App\Http\Controllers\PlatformController::class, 'updateHospital'])->name('hospital.update');
    Route::delete('/hospital/logo', [\App\Http\Controllers\PlatformController::class, 'destroyLogo'])->name('hospital.logo.destroy');

    // ─── Agents ────────────────────────────────────────────────────────────────
    Route::resource('agents', \App\Http\Controllers\AgentController::class)->except('show')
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
        // Interrogé par l'en-tête pour tous les rôles ; le contrôleur filtre.
        Route::get('/notifications', [\App\Http\Controllers\RendezVousController::class, 'notifications'])->name('notifications');

        Route::middleware('role:SuperAdmin|Admin|Médecin|Infirmier|Réceptionniste')->group(function () {
            Route::get('/', [\App\Http\Controllers\RendezVousController::class, 'index'])->name('index');
            Route::get('/events', [\App\Http\Controllers\RendezVousController::class, 'events'])->name('events');
        });

        Route::middleware('role:SuperAdmin|Admin|Médecin|Réceptionniste')->group(function () {
            Route::get('/create', [\App\Http\Controllers\RendezVousController::class, 'create'])->name('create');
            Route::post('/', [\App\Http\Controllers\RendezVousController::class, 'store'])->name('store');
            Route::put('/{rendezvou}', [\App\Http\Controllers\RendezVousController::class, 'update'])->name('update');
            Route::patch('/{rendezvou}/status', [\App\Http\Controllers\RendezVousController::class, 'updateStatus'])->name('status');
            Route::patch('/{rendezvou}/move', [\App\Http\Controllers\RendezVousController::class, 'move'])->name('move');
            Route::post('/{rendezvou}/remind', [\App\Http\Controllers\RendezVousController::class, 'sendReminder'])->name('remind');
            Route::post('/{rendezvou}/arrive', [\App\Http\Controllers\RendezVousController::class, 'markArrived'])->name('arrive');
            Route::delete('/{rendezvou}', [\App\Http\Controllers\RendezVousController::class, 'destroy'])->name('destroy');
        });

        Route::get('/{rendezvou}', [\App\Http\Controllers\RendezVousController::class, 'show'])->name('show')
            ->middleware('role:SuperAdmin|Admin|Médecin|Infirmier|Réceptionniste');
    });

    // ─── Planning du personnel ─────────────────────────────────────────────────
    Route::get('gardes', [GardeController::class, 'index'])->name('gardes.index')
        ->middleware('role:SuperAdmin|Admin|Médecin|Infirmier|Réceptionniste|Pharmacien');
    Route::resource('gardes', GardeController::class)->only(['store', 'destroy'])->middleware('role:SuperAdmin|Admin');

    // ─── Rapports ──────────────────────────────────────────────────────────────
    Route::middleware('role:SuperAdmin|Admin|Comptable')->group(function () {
        Route::get('rapports', [RapportController::class, 'index'])->name('rapports.index');
        Route::get('rapports/export', [RapportController::class, 'export'])->name('rapports.export');
    });

    // ─── Patients ──────────────────────────────────────────────────────────────
    // Suppression réservée aux administrateurs (dossier médical).
    Route::middleware('role:SuperAdmin|Admin')->group(function () {
        Route::get('patients-qualite', [\App\Http\Controllers\PatientController::class, 'qualite'])->name('patients.qualite');
        Route::post('patients-qualite/relier', [\App\Http\Controllers\PatientController::class, 'relier'])->name('patients.relier');
        Route::post('patients/{patient}/fusionner', [\App\Http\Controllers\PatientController::class, 'fusionner'])->name('patients.fusionner');
    });
    Route::get('patients-recherche', [\App\Http\Controllers\PatientController::class, 'recherche'])
        ->name('patients.recherche')
        ->middleware('role:SuperAdmin|Admin|Médecin|Infirmier|Réceptionniste|Comptable');
    Route::resource('patients', \App\Http\Controllers\PatientController::class)
        ->only('destroy')
        ->middleware('role:SuperAdmin|Admin');
    Route::resource('patients', \App\Http\Controllers\PatientController::class)
        ->except('destroy')
        ->middleware('role:SuperAdmin|Admin|Médecin|Infirmier|Réceptionniste|Comptable');
    Route::get('patients-export', [\App\Http\Controllers\PatientController::class, 'export'])
        ->name('patients.export')
        ->middleware('role:SuperAdmin|Admin');

    // ─── Médical ───────────────────────────────────────────────────────────────
    Route::resource('fiches', \App\Http\Controllers\FicheController::class)->parameters(['fiches' => 'fiche'])->except('show')
        ->middleware('role:SuperAdmin|Admin|Médecin|Infirmier');
    Route::resource('consultations', \App\Http\Controllers\ConsultationController::class)->except('show')
        ->middleware('role:SuperAdmin|Admin|Médecin|Infirmier');
    Route::resource('ordonnances', \App\Http\Controllers\OrdonnanceController::class)->except('show')
        ->middleware('role:SuperAdmin|Admin|Médecin|Infirmier');
    Route::get('ordonnances/{ordonnance}/pdf', [\App\Http\Controllers\OrdonnanceController::class, 'generatePdf'])
        ->name('ordonnances.pdf')
        ->middleware('role:SuperAdmin|Admin|Médecin|Infirmier|Pharmacien');

    // ─── Laboratoire ───────────────────────────────────────────────────────────
    Route::resource('labo', LaboController::class)->except('show')
        ->middleware('role:SuperAdmin|Admin|Médecin|Infirmier');

    Route::get('labo/{labo}/pdf', [LaboController::class, 'pdf'])->name('labo.pdf')
        ->middleware('role:SuperAdmin|Admin|Médecin|Infirmier');
    Route::resource('modeles-examen', ModeleExamenController::class)->only(['index', 'store', 'update', 'destroy'])
        ->parameters(['modeles-examen' => 'modele'])
        ->middleware('role:SuperAdmin|Admin|Médecin');

    // ─── Pharmacie & Stocks ────────────────────────────────────────────────────
    Route::middleware('role:SuperAdmin|Admin|Pharmacien')->group(function () {
        Route::get('pharmacie', [DelivranceController::class, 'index'])->name('delivrances.index');
        Route::get('pharmacie/ordonnances/{ordonnance}', [DelivranceController::class, 'create'])->name('delivrances.create');
        Route::post('pharmacie/ordonnances/{ordonnance}', [DelivranceController::class, 'store'])->name('delivrances.store');
        Route::patch('delivrances/{delivrance}/annuler', [DelivranceController::class, 'annuler'])->name('delivrances.annuler');
        Route::get('produits/{produit}/stock', [ProduitController::class, 'stock'])->name('produits.stock');
        Route::post('produits/{produit}/inventaire', [ProduitController::class, 'inventaire'])->name('produits.inventaire');
    });
    Route::resource('produits', ProduitController::class)->except('show')
        ->middleware('role:SuperAdmin|Admin|Pharmacien');
    Route::resource('commandes', \App\Http\Controllers\CommandeController::class)->except('show')
        ->middleware('role:SuperAdmin|Admin|Pharmacien');
    Route::resource('receptions', \App\Http\Controllers\ReceptionController::class)->except('show')
        ->middleware('role:SuperAdmin|Admin|Pharmacien');
    Route::resource('fournisseurs', \App\Http\Controllers\FournisseurController::class)->except('show')
        ->middleware('role:SuperAdmin|Admin|Pharmacien');

    // ─── Hébergement ───────────────────────────────────────────────────────────
    Route::resource('chambres', \App\Http\Controllers\ChambreController::class)->except('show')
        ->middleware('role:SuperAdmin|Admin|Médecin|Infirmier|Réceptionniste');
    Route::resource('hebergements', HebergementController::class)->except('show')
        ->middleware('role:SuperAdmin|Admin|Médecin|Infirmier|Réceptionniste');

    Route::patch('hebergements/{hebergement}/sortie', [HebergementController::class, 'sortie'])
        ->name('hebergements.sortie')
        ->middleware('role:SuperAdmin|Admin|Médecin|Infirmier|Réceptionniste');

    // ─── Finances ──────────────────────────────────────────────────────────────
    Route::resource('factures', FactureController::class)->except('destroy')
        ->middleware('role:SuperAdmin|Admin|Comptable|Réceptionniste');
    // Annulations : administrateurs seulement.
    Route::middleware('role:SuperAdmin|Admin')->group(function () {
        Route::patch('factures/{facture}/annuler', [FactureController::class, 'annuler'])->name('factures.annuler');
        Route::patch('paiements/{paiement}/annuler', [PaymentController::class, 'annuler'])->name('paiements.annuler');
    });
    Route::middleware('role:SuperAdmin|Admin|Comptable|Réceptionniste')->group(function () {
        Route::get('paiements/{paiement}/recu', [PaymentController::class, 'recu'])->name('paiements.recu');
        Route::get('caisse', [CaisseController::class, 'index'])->name('caisse.index');
        Route::post('caisse/ouvrir', [CaisseController::class, 'ouvrir'])->name('caisse.ouvrir');
        Route::post('caisse/fermer', [CaisseController::class, 'fermer'])->name('caisse.fermer');
        Route::post('hebergements/{hebergement}/facturer', [HebergementController::class, 'facturer'])->name('hebergements.facturer');
    });
    Route::middleware('role:SuperAdmin|Admin|Comptable')->group(function () {
        Route::resource('tarifs', TarifController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('entreprises', EntrepriseController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
        Route::post('entreprises/{entreprise}/releves', [EntrepriseController::class, 'genererReleve'])->name('releves.store');
        Route::post('releves/{releve}/regler', [EntrepriseController::class, 'reglerReleve'])->name('releves.regler');
        Route::delete('releves/{releve}', [EntrepriseController::class, 'supprimerReleve'])->name('releves.destroy');
        Route::get('releves/{releve}/pdf', [EntrepriseController::class, 'pdfReleve'])->name('releves.pdf');
    });
    Route::get('factures/{facture}/pdf', [FactureController::class, 'generatePdf'])
        ->name('factures.pdf')
        ->middleware('role:SuperAdmin|Admin|Comptable|Réceptionniste');
    Route::get('factures-export', [FactureController::class, 'export'])
        ->name('factures.export')
        ->middleware('role:SuperAdmin|Admin|Comptable');
    // Paiement Routes
    Route::middleware('role:SuperAdmin|Admin|Comptable|Réceptionniste')->group(function () {
        Route::get('/factures/{facture}/checkout', [PaymentController::class, 'checkout'])->name('factures.checkout');
        Route::post('/factures/{facture}/checkout', [PaymentController::class, 'process'])->name('factures.checkout.process');
        Route::get('/factures/{facture}/payment/success', [PaymentController::class, 'success'])->name('factures.payment.success');
        Route::get('/factures/{facture}/payment/cancel', [PaymentController::class, 'cancel'])->name('factures.payment.cancel');
    });
});

require __DIR__.'/auth.php';
