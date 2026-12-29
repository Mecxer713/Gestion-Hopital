<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use App\Droits\Acces;
use Illuminate\Support\Facades\Route;
use Modules\Logistique\Http\DemandeMaterielController;
use Modules\Logistique\Http\EquipementController;
use Modules\Logistique\Imports\EquipementsImport;

Acces::import('equipements', EquipementsImport::class, 'EQUIPEMENTS');
Acces::ressource('equipements', EquipementController::class, 'EQUIPEMENTS', ['index', 'store', 'show', 'update', 'destroy'], ['equipements' => 'equipement']);
Route::post('equipements/{equipement}/maintenances', [EquipementController::class, 'planifier'])->name('maintenances.store')->middleware('can:MAINTENANCES:CREATE');
Route::patch('maintenances/{maintenance}', [EquipementController::class, 'clore'])->name('maintenances.clore')->middleware('can:MAINTENANCES:VALIDATE');

Acces::ressource('demandes-materiel', DemandeMaterielController::class, 'DEMANDES_MATERIEL', ['index', 'store'], ['demandes-materiel' => 'demande']);
Route::patch('demandes-materiel/{demande}', [DemandeMaterielController::class, 'traiter'])->name('demandes-materiel.traiter')->middleware('can:DEMANDES_MATERIEL:VALIDATE');
