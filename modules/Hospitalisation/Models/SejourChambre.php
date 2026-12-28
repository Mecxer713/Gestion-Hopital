<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Hospitalisation\Models;

use Illuminate\Database\Eloquent\Model;

/** Cloisonnée par son parent : ne jamais la lire sans passer par lui. */
class SejourChambre extends Model
{
    protected $table = 'sejour_chambres';

    protected $guarded = [];

    public function hebergement()
    {
        return $this->belongsTo(Hebergement::class);
    }
}
