<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Models;

use Illuminate\Database\Eloquent\Model;

/** Cloisonnée par son parent : ne jamais la lire sans passer par lui. */
class FactureLigne extends Model
{
    protected $table = 'facture_lignes';

    protected $guarded = [];

    public function facture()
    {
        return $this->belongsTo(Facture::class);
    }

    public function tarif()
    {
        return $this->belongsTo(Tarif::class)->withTrashed();
    }
}
