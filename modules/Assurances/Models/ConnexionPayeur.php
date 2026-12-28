<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Assurances\Models;

use App\Models\Traits\BelongsToProprietaite;
use Illuminate\Database\Eloquent\Model;

class ConnexionPayeur extends Model
{
    use BelongsToProprietaite;

    protected $table = 'connexions_payeurs';

    protected $guarded = [];

    protected $hidden = ['jeton'];

    protected $casts = ['jeton' => 'encrypted', 'actif' => 'boolean'];
}
