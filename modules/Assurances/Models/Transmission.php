<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Assurances\Models;

use App\Models\Traits\BelongsToProprietaite;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class Transmission extends Model
{
    use BelongsToProprietaite;

    const ENVOYEE = 'Envoyée';

    const ECHEC = 'Échec';

    protected $guarded = [];

    protected $casts = ['created_at' => 'datetime:Y-m-d H:i'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
