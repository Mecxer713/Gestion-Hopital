<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use App\Droits\Acces;
use Illuminate\Support\Facades\Route;
use Modules\Facturation\Http\AvoirController;
use Modules\Facturation\Http\CaisseController;
use Modules\Facturation\Http\CompteController;
use Modules\Facturation\Http\CouvertureController;
use Modules\Facturation\Http\EntrepriseController;
use Modules\Facturation\Http\FactureController;
use Modules\Facturation\Http\PaymentController;
use Modules\Facturation\Http\TarifController;
use Modules\Facturation\Imports\PayeursImport;
use Modules\Facturation\Imports\TarifsImport;

Acces::ressource('factures', FactureController::class, 'FACTURES', ['index', 'create', 'store', 'show', 'edit', 'update']);
Route::get('factures/{facture}/pdf', [FactureController::class, 'generatePdf'])->name('factures.pdf')->middleware('can:FACTURES:PRINT');
Route::get('factures-export', [FactureController::class, 'export'])->name('factures.export')->middleware('can:FACTURES:EXPORT');
Route::patch('factures/{facture}/annuler', [FactureController::class, 'annuler'])->name('factures.annuler')->middleware('can:FACTURES:DELETE');

Route::put('factures/{facture}/remise', [FactureController::class, 'remise'])->name('factures.remise')->middleware('can:FACTURES:DISCOUNT');

Route::get('comptes', [CompteController::class, 'index'])->name('comptes.index')->middleware('can:COMPTES:READ');
Route::get('patients/{patient}/compte', [CompteController::class, 'show'])->name('comptes.show')->middleware('can:COMPTES:READ');
Route::post('patients/{patient}/compte/facturer', [CompteController::class, 'facturer'])->name('comptes.facturer')->middleware('can:FACTURES:CREATE');
Route::put('comptes/actes/{acte}', [CompteController::class, 'update'])->name('comptes.actes.update')->middleware('can:COMPTES:UPDATE');
Route::patch('comptes/actes/{acte}/retirer', [CompteController::class, 'retirer'])->name('comptes.actes.retirer')->middleware('can:COMPTES:DELETE');

Route::middleware('can:PAIEMENTS:CREATE')->group(function () {
    Route::get('factures/{facture}/checkout', [PaymentController::class, 'checkout'])->name('factures.checkout');
    Route::post('factures/{facture}/checkout', [PaymentController::class, 'process'])->name('factures.checkout.process');
    Route::get('factures/{facture}/payment/success', [PaymentController::class, 'success'])->name('factures.payment.success');
    Route::get('factures/{facture}/payment/cancel', [PaymentController::class, 'cancel'])->name('factures.payment.cancel');
});
Route::get('paiements/{paiement}/recu', [PaymentController::class, 'recu'])->name('paiements.recu')->middleware('can:PAIEMENTS:PRINT');
Route::patch('paiements/{paiement}/annuler', [PaymentController::class, 'annuler'])->name('paiements.annuler')->middleware('can:PAIEMENTS:DELETE');
Route::post('factures/{facture}/avoir', [AvoirController::class, 'store'])->name('avoirs.store')->middleware('can:AVOIRS:CREATE');
Route::post('factures/{facture}/rembourser', [AvoirController::class, 'rembourser'])->name('avoirs.rembourser')->middleware('can:AVOIRS:VALIDATE');

Route::get('caisse', [CaisseController::class, 'index'])->name('caisse.index')->middleware('can:CAISSE:READ');
Route::post('caisse/ouvrir', [CaisseController::class, 'ouvrir'])->name('caisse.ouvrir')->middleware('can:CAISSE:CREATE');
Route::post('caisse/fermer', [CaisseController::class, 'fermer'])->name('caisse.fermer')->middleware('can:CAISSE:CREATE');
Route::post('caisse/taux', [CaisseController::class, 'taux'])->name('caisse.taux')->middleware('can:CAISSE:RATE');

Route::get('patients/{patient}/couvertures', [CouvertureController::class, 'index'])->name('couvertures.index')->middleware('can:COUVERTURES:READ');
Route::post('patients/{patient}/couvertures', [CouvertureController::class, 'store'])->name('couvertures.store')->middleware('can:COUVERTURES:CREATE');
Acces::ressource('couvertures', CouvertureController::class, 'COUVERTURES', ['update', 'destroy']);

Acces::import('tarifs', TarifsImport::class, 'TARIFS');
Acces::ressource('tarifs', TarifController::class, 'TARIFS', ['index', 'store', 'update', 'destroy']);
Acces::import('entreprises', PayeursImport::class, 'PAYEURS');
Acces::ressource('entreprises', EntrepriseController::class, 'PAYEURS', ['index', 'store', 'show', 'update', 'destroy']);
Route::post('entreprises/{entreprise}/releves', [EntrepriseController::class, 'genererReleve'])->name('releves.store')->middleware('can:RELEVES:CREATE');
Route::post('releves/{releve}/regler', [EntrepriseController::class, 'reglerReleve'])->name('releves.regler')->middleware('can:RELEVES:VALIDATE');
Route::delete('releves/{releve}', [EntrepriseController::class, 'supprimerReleve'])->name('releves.destroy')->middleware('can:RELEVES:DELETE');
Route::get('releves/{releve}/pdf', [EntrepriseController::class, 'pdfReleve'])->name('releves.pdf')->middleware('can:RELEVES:READ');
