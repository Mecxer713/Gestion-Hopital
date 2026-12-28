<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use Illuminate\Support\Facades\Route;
use Modules\Echanges\Http\ClientApiController;

Route::resource('echanges', ClientApiController::class)->only(['index', 'store', 'destroy'])->parameters(['echanges' => 'client'])
    ->middleware('role:SuperAdmin|Admin');
