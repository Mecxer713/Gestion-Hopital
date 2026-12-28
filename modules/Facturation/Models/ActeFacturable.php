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
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/** Acte fait dans un service, en attente de facture. */
class ActeFacturable extends Model
{
    use BelongsToProprietaite, LogsActivity;

    const A_FACTURER = 'À facturer';

    const FACTURE = 'Facturé';

    const ANNULE = 'Annulé';

    protected $table = 'actes_a_facturer';

    protected $guarded = [];

    protected $casts = ['quantite' => 'float', 'prix' => 'float', 'realise_le' => 'datetime:Y-m-d H:i'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function scopeAFacturer(Builder $query): Builder
    {
        return $query->where('statut', self::A_FACTURER);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function compte()
    {
        return $this->belongsTo(ComptePatient::class, 'compte_id');
    }

    public function tarif()
    {
        return $this->belongsTo(Tarif::class)->withTrashed();
    }

    public function facture()
    {
        return $this->belongsTo(Facture::class);
    }

    /** Ligne de facture : le prix est celui du jour de l'acte. */
    public function ligne(): array
    {
        return [
            'categorie' => $this->categorie, 'libelle' => $this->libelle, 'quantite' => $this->quantite, 'prix_unitaire' => $this->prix,
            'groupe_taxe' => $this->tarif?->groupe_taxe, 'programme_id' => $this->tarif?->programme_id,
        ];
    }
}
