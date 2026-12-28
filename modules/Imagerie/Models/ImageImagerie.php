<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Imagerie\Models;

use Illuminate\Database\Eloquent\Model;

/** Cloisonnée par sa demande : ne jamais la lire sans passer par elle. */
class ImageImagerie extends Model
{
    protected $table = 'images_imagerie';

    protected $guarded = [];

    protected $hidden = ['chemin'];

    public function demande()
    {
        return $this->belongsTo(DemandeImagerie::class, 'demande_id');
    }
}
