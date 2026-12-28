<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Soins\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Stock\Models\Produit;

/** Cloisonnée par son parent : ne jamais la lire sans passer par lui. */
class OrdonnanceLigne extends Model
{
    protected $table = 'ordonnance_lignes';

    protected $guarded = [];

    protected $casts = ['quantite' => 'integer', 'quantite_delivree' => 'integer'];

    public function produit()
    {
        return $this->belongsTo(Produit::class);
    }

    public function ordonnance()
    {
        return $this->belongsTo(Ordonnance::class);
    }
}
