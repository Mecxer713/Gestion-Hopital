<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Models;

use App\Models\Traits\BelongsToProprietaite;
use Illuminate\Database\Eloquent\Model;

/** 1 « de » vaut « taux » « vers ». Un nouveau taux s'ajoute, l'ancien reste dans l'historique. */
class TauxChange extends Model
{
    use BelongsToProprietaite;

    protected $table = 'taux_change';

    protected $guarded = [];

    protected $casts = ['taux' => 'float', 'created_at' => 'datetime:Y-m-d H:i'];
}
