<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Agenda\Models;

use App\Models\Traits\BelongsToProprietaite;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Garde extends Model
{
    use BelongsToProprietaite;

    const ABSENCE = 'Absence';

    const TYPES = ['Service', 'Garde', 'Astreinte', self::ABSENCE];

    protected $guarded = [];

    protected $casts = ['debut' => 'datetime:Y-m-d H:i', 'fin' => 'datetime:Y-m-d H:i', 'valide_le' => 'datetime:Y-m-d H:i'];

    public function scopePendant(Builder $query, mixed $debut, mixed $fin): Builder
    {
        return $query->where('debut', '<', $fin)->where('fin', '>', $debut);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
