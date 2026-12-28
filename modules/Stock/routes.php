<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Support\Facades\Route;
use Modules\Stock\Http\CommandeController;
use Modules\Stock\Http\FournisseurController;
use Modules\Stock\Http\ProduitController;
use Modules\Stock\Http\ReceptionController;

Route::middleware('role:SuperAdmin|Admin|Pharmacien')->group(function () {
    Route::get('produits/{produit}/stock', [ProduitController::class, 'stock'])->name('produits.stock');
    Route::post('produits/{produit}/inventaire', [ProduitController::class, 'inventaire'])->name('produits.inventaire');
    Route::resource('produits', ProduitController::class)->except('show');
    Route::resource('commandes', CommandeController::class)->except('show');
    Route::resource('receptions', ReceptionController::class)->except('show');
    Route::resource('fournisseurs', FournisseurController::class)->except('show');
});
