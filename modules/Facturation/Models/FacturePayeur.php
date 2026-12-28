<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Patients\Models\Entreprise;

/** Part d'une facture due par un payeur. Cloisonnée par sa facture et son payeur : ne jamais la lire sans l'un d'eux. */
class FacturePayeur extends Model
{
    protected $table = 'facture_payeurs';

    protected $guarded = [];

    protected $casts = ['montant' => 'float', 'taux' => 'float'];

    public function facture()
    {
        return $this->belongsTo(Facture::class);
    }

    public function entreprise()
    {
        return $this->belongsTo(Entreprise::class)->withTrashed();
    }
}
