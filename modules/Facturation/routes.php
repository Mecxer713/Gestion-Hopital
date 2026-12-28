<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Support\Facades\Route;
use Modules\Facturation\Http\AvoirController;
use Modules\Facturation\Http\CaisseController;
use Modules\Facturation\Http\CouvertureController;
use Modules\Facturation\Http\EntrepriseController;
use Modules\Facturation\Http\FactureController;
use Modules\Facturation\Http\PaymentController;
use Modules\Facturation\Http\TarifController;

Route::middleware('role:SuperAdmin|Admin|Comptable|Réceptionniste')->group(function () {
    Route::resource('factures', FactureController::class)->except('destroy');
    Route::get('factures/{facture}/pdf', [FactureController::class, 'generatePdf'])->name('factures.pdf');
    Route::get('factures/{facture}/checkout', [PaymentController::class, 'checkout'])->name('factures.checkout');
    Route::post('factures/{facture}/checkout', [PaymentController::class, 'process'])->name('factures.checkout.process');
    Route::get('factures/{facture}/payment/success', [PaymentController::class, 'success'])->name('factures.payment.success');
    Route::get('factures/{facture}/payment/cancel', [PaymentController::class, 'cancel'])->name('factures.payment.cancel');
    Route::get('paiements/{paiement}/recu', [PaymentController::class, 'recu'])->name('paiements.recu');
    Route::get('caisse', [CaisseController::class, 'index'])->name('caisse.index');
    Route::post('caisse/ouvrir', [CaisseController::class, 'ouvrir'])->name('caisse.ouvrir');
    Route::post('caisse/fermer', [CaisseController::class, 'fermer'])->name('caisse.fermer');
    Route::get('patients/{patient}/couvertures', [CouvertureController::class, 'index'])->name('couvertures.index');
    Route::post('patients/{patient}/couvertures', [CouvertureController::class, 'store'])->name('couvertures.store');
    Route::resource('couvertures', CouvertureController::class)->only(['update', 'destroy']);
});

// Annulations : administrateurs seulement.
Route::middleware('role:SuperAdmin|Admin')->group(function () {
    Route::patch('factures/{facture}/annuler', [FactureController::class, 'annuler'])->name('factures.annuler');
    Route::patch('paiements/{paiement}/annuler', [PaymentController::class, 'annuler'])->name('paiements.annuler');
});

Route::middleware('role:SuperAdmin|Admin|Comptable')->group(function () {
    Route::get('factures-export', [FactureController::class, 'export'])->name('factures.export');
    Route::post('factures/{facture}/avoir', [AvoirController::class, 'store'])->name('avoirs.store');
    Route::post('factures/{facture}/rembourser', [AvoirController::class, 'rembourser'])->name('avoirs.rembourser');
    Route::post('caisse/taux', [CaisseController::class, 'taux'])->name('caisse.taux');
    Route::resource('tarifs', TarifController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('entreprises', EntrepriseController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
    Route::post('entreprises/{entreprise}/releves', [EntrepriseController::class, 'genererReleve'])->name('releves.store');
    Route::post('releves/{releve}/regler', [EntrepriseController::class, 'reglerReleve'])->name('releves.regler');
    Route::delete('releves/{releve}', [EntrepriseController::class, 'supprimerReleve'])->name('releves.destroy');
    Route::get('releves/{releve}/pdf', [EntrepriseController::class, 'pdfReleve'])->name('releves.pdf');
});
