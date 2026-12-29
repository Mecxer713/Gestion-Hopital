<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use App\Droits\Acces;
use Illuminate\Support\Facades\Route;
use Modules\Stock\Http\CommandeController;
use Modules\Stock\Http\FournisseurController;
use Modules\Stock\Http\ProduitController;
use Modules\Stock\Http\ReceptionController;
use Modules\Stock\Imports\FournisseursImport;
use Modules\Stock\Imports\ProduitsImport;

Route::get('produits/{produit}/stock', [ProduitController::class, 'stock'])->name('produits.stock')->middleware('can:PRODUITS:READ');
Route::post('produits/{produit}/inventaire', [ProduitController::class, 'inventaire'])->name('produits.inventaire')->middleware('can:PRODUITS:VALIDATE');
Acces::import('produits', ProduitsImport::class, 'PRODUITS');
Acces::ressource('produits', ProduitController::class, 'PRODUITS', ['index', 'create', 'store', 'edit', 'update', 'destroy']);
Acces::ressource('commandes', CommandeController::class, 'COMMANDES', ['index', 'create', 'store', 'edit', 'update', 'destroy']);
Acces::ressource('receptions', ReceptionController::class, 'RECEPTIONS', ['index', 'create', 'store', 'edit', 'update', 'destroy']);
Acces::import('fournisseurs', FournisseursImport::class, 'FOURNISSEURS');
Acces::ressource('fournisseurs', FournisseurController::class, 'FOURNISSEURS', ['index', 'create', 'store', 'edit', 'update', 'destroy']);
