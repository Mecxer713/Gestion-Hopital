<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Administration\Models;

use App\Models\Traits\BelongsToProprietaite;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Agent extends Model
{
    use SoftDeletes;
    use BelongsToProprietaite;

    protected $guarded = [];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
