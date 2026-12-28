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
class TransactionGoPay extends Model
{
    protected $table = 'transactions_gopay';

    protected $guarded = [];

    public function facture()
    {
        return $this->belongsTo(Facture::class);
    }
}
