<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Stock\Models;
use App\Models\Traits\BelongsToProprietaite;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Stock\Services\StockService;

class Produit extends Model
{
    use HasFactory;
    use SoftDeletes;
    use BelongsToProprietaite;

    const NATURES = ['Médicament', 'Consommable', 'Réactif'];

    protected $guarded = [];

    protected static function booted(): void
    {
        // La quantité saisie à la création devient le premier lot.
        static::created(function (Produit $produit) {
            if ((int) $produit->quantite > 0) {
                app(StockService::class)->entrer($produit, (int) $produit->quantite, 'Stock initial', $produit->date_expiration, 'Stock initial');
            }
        });
    }

    public function lots()
    {
        return $this->hasMany(LotProduit::class);
    }

    public function mouvements()
    {
        return $this->hasMany(MouvementStock::class);
    }
}
