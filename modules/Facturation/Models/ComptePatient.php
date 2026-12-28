<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Models;

use App\Models\Traits\BelongsToProprietaite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Patients\Models\Patient;

/** Compte d'une visite ou d'un séjour : les actes s'y ajoutent au fur et à mesure, puis donnent la facture. */
class ComptePatient extends Model
{
    use BelongsToProprietaite;

    const VISITE = 'Visite';

    const SEJOUR = 'Séjour';

    protected $table = 'comptes_patient';

    protected $guarded = [];

    protected $casts = ['ouvert_le' => 'datetime:Y-m-d H:i', 'ferme_le' => 'datetime:Y-m-d H:i'];

    public function scopeOuverts(Builder $query): Builder
    {
        return $query->whereNull('ferme_le');
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function actes()
    {
        return $this->hasMany(ActeFacturable::class, 'compte_id')->orderBy('realise_le')->orderBy('id');
    }
}
