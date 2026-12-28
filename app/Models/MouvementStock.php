<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Models;

use App\Models\Traits\BelongsToProprietaite;
use Illuminate\Database\Eloquent\Model;

class MouvementStock extends Model
{
    use BelongsToProprietaite;

    protected $table = 'mouvements_stock';

    protected $guarded = [];

    public function lot()
    {
        return $this->belongsTo(LotProduit::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
