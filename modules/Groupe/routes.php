<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use App\Droits\Acces;
use Illuminate\Support\Facades\Route;
use Modules\Groupe\Http\GroupeController;

// Le contrôleur vérifie que la plateforme a désigné cette personne pour un groupe.
Route::get('groupe', [GroupeController::class, 'tableau'])->name('groupe.tableau');

Route::name('platform.')->group(fn () => Acces::ressource('platform/groupes', GroupeController::class, 'GROUPES', ['index', 'store', 'show', 'update', 'destroy']));
