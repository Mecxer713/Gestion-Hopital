<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Models;

use App\Models\Traits\BelongsToProprietaite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Hebergement extends Model
{
    use SoftDeletes;
    use BelongsToProprietaite;

    protected $guarded = [];

    public function chambre()
    {
        return $this->belongsTo(Chambre::class);
    }

    /** Patients encore hospitalisés. */
    public function scopeEnCours(Builder $query): Builder
    {
        return $query->whereNull('dateSortie');
    }
}
