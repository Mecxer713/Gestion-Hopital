<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ResultatLabo extends Model
{
    use HasFactory;

    protected $fillable = [
        'examen_labo_id',
        'parametre',
        'valeur',
        'unite',
        'valeur_reference',
        'interpretation',
    ];

    public function examen()
    {
        return $this->belongsTo(ExamenLabo::class, 'examen_labo_id');
    }
}
