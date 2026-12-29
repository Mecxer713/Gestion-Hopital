<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use App\Droits\Acces;
use Illuminate\Support\Facades\Route;
use Modules\Hospitalisation\Http\ChambreController;
use Modules\Hospitalisation\Http\HebergementController;
use Modules\Hospitalisation\Imports\ChambresImport;

Acces::import('chambres', ChambresImport::class, 'CHAMBRES');
Acces::ressource('chambres', ChambreController::class, 'CHAMBRES', ['index', 'create', 'store', 'edit', 'update', 'destroy']);
Acces::ressource('hebergements', HebergementController::class, 'HEBERGEMENTS', ['index', 'create', 'store', 'edit', 'update', 'destroy']);
Route::patch('hebergements/{hebergement}/sortie', [HebergementController::class, 'sortie'])->name('hebergements.sortie')->middleware('can:HEBERGEMENTS:DISCHARGE');
Route::post('hebergements/{hebergement}/facturer', [HebergementController::class, 'facturer'])->name('hebergements.facturer')->middleware('can:HEBERGEMENTS:BILL');
