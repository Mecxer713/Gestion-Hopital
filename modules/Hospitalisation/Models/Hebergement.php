<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Hospitalisation\Models;

use App\Models\Traits\BelongsToProprietaite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Facturation\Models\Facture;
use Modules\Patients\Models\Patient;

class Hebergement extends Model
{
    use SoftDeletes;
    use BelongsToProprietaite;

    const ISSUES = ['Guéri ou amélioré', 'Transféré', 'Sorti contre avis médical', 'Évadé', 'Décédé'];

    protected $guarded = [];

    public function chambre()
    {
        return $this->belongsTo(Chambre::class);
    }

    /** Patients encore hospitalisés. */
    public function scopeEnCours(Builder $query): Builder
    {
        return $query->whereNull('dateSortie');
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function sejours()
    {
        return $this->hasMany(SejourChambre::class)->orderBy('id');
    }

    public function factures()
    {
        return $this->hasMany(Facture::class);
    }

    /** Facture du séjour, sauf si elle a été annulée. */
    public function factureActive(): ?Facture
    {
        return $this->factures()->where('statut', '!=', Facture::ANNULEE)->first();
    }
}
