<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Laboratoire\Models;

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
        'valeur_min',
        'valeur_max',
        'anormal',
    ];

    protected $casts = ['anormal' => 'boolean', 'valeur_min' => 'float', 'valeur_max' => 'float'];

    public function examen()
    {
        return $this->belongsTo(ExamenLabo::class, 'examen_labo_id');
    }

    /** Texte de référence saisi, sinon les bornes chiffrées. */
    public function reference(): string
    {
        return $this->valeur_reference ?: match (true) {
            $this->valeur_min !== null && $this->valeur_max !== null => "{$this->valeur_min} à {$this->valeur_max}",
            $this->valeur_min !== null => "au moins {$this->valeur_min}",
            $this->valeur_max !== null => "au plus {$this->valeur_max}",
            default => '',
        };
    }
}
