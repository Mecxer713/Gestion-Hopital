<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Laboratoire\Models;

use Illuminate\Database\Eloquent\Model;

/** Cloisonnée par son parent : ne jamais la lire sans passer par lui. */
class ModeleExamenParametre extends Model
{
    protected $table = 'modele_examen_parametres';

    protected $guarded = [];

    protected $casts = ['valeur_min' => 'float', 'valeur_max' => 'float'];

    public function modele()
    {
        return $this->belongsTo(ModeleExamen::class, 'modele_examen_id');
    }
}
