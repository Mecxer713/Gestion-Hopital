<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Stock\Models;

use App\Models\Traits\BelongsToProprietaite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class LotProduit extends Model
{
    use BelongsToProprietaite;

    protected $table = 'lots_produit';

    protected $guarded = [];

    protected $casts = ['date_peremption' => 'date:Y-m-d'];

    /** Lots utilisables : non vides et non périmés, le plus proche de sa péremption d'abord. */
    public function scopeDisponibles(Builder $query): Builder
    {
        return $query->where('quantite', '>', 0)
            ->where(fn ($q) => $q->whereNull('date_peremption')->orWhere('date_peremption', '>=', now()->toDateString()))
            ->orderByRaw('date_peremption is null')->orderBy('date_peremption')->orderBy('id');
    }

    public function produit()
    {
        return $this->belongsTo(Produit::class)->withTrashed();
    }
}
