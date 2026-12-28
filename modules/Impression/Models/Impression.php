<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Impression\Models;

use App\Models\Traits\BelongsToProprietaite;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class Impression extends Model
{
    use BelongsToProprietaite;

    const UPDATED_AT = null;

    protected $guarded = [];

    protected $casts = ['created_at' => 'datetime:Y-m-d H:i'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function imprimante()
    {
        return $this->belongsTo(Imprimante::class);
    }
}
