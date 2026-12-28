<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Logistique\Models;

use App\Models\Traits\BelongsToProprietaite;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class Maintenance extends Model
{
    use BelongsToProprietaite;

    const PANNE = 'Panne';

    const ENTRETIEN = 'Entretien';

    protected $guarded = [];

    protected $casts = ['prevue_le' => 'date:Y-m-d', 'faite_le' => 'date:Y-m-d', 'cout' => 'float'];

    public function equipement()
    {
        return $this->belongsTo(Equipement::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
