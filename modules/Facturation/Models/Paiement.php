<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Models;

use App\Models\Traits\BelongsToProprietaite;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Paiement extends Model
{
    use BelongsToProprietaite, LogsActivity;

    protected $table = 'paiements';

    protected $guarded = [];

    protected static function booted(): void
    {
        // Sans change, ce qui est reçu est ce qui est compté.
        static::creating(function (Paiement $paiement) {
            $paiement->montant_recu ??= $paiement->montant;
            $paiement->devise_recue ??= $paiement->devise;
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    const ESPECES = 'Espèces';

    const GOPAY = 'GoPay';

    const VIREMENT = 'Virement';

    protected $casts = [
        'recu_le' => 'datetime:Y-m-d H:i',
        'annule_le' => 'datetime:Y-m-d H:i',
    ];

    public function scopeValides(Builder $query): Builder
    {
        return $query->whereNull('annule_le');
    }

    public function facture()
    {
        return $this->belongsTo(Facture::class)->withTrashed();
    }

    public function releve()
    {
        return $this->belongsTo(ReleveEntreprise::class, 'releve_entreprise_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function session()
    {
        return $this->belongsTo(SessionCaisse::class, 'session_caisse_id');
    }
}
