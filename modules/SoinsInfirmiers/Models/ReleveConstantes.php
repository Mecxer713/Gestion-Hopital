<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\SoinsInfirmiers\Models;

use App\Models\Traits\BelongsToProprietaite;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Constantes d'un patient à un moment. Une erreur se corrige par un nouveau relevé. */
class ReleveConstantes extends Model
{
    use BelongsToProprietaite;

    protected $table = 'releves_constantes';

    protected $guarded = [];

    protected $casts = ['mesures' => 'array', 'pris_le' => 'datetime:Y-m-d H:i'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
