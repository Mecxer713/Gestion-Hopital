<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

use App\Droits\Acces;
use Modules\Echanges\Http\ClientApiController;

Acces::ressource('echanges', ClientApiController::class, 'API', ['index', 'store', 'destroy'], ['echanges' => 'client']);
