<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Assurances\Models;

use App\Models\Traits\BelongsToProprietaite;
use Illuminate\Database\Eloquent\Model;
use Modules\Patients\Models\Entreprise;
use Modules\Patients\Models\Patient;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/** Accord préalable demandé à un payeur, avant une opération ou une hospitalisation. */
class PriseEnCharge extends Model
{
    use BelongsToProprietaite, LogsActivity;

    const DEMANDE = 'Demandé';

    const ACCORDE = 'Accordé';

    const REFUSE = 'Refusé';

    protected $table = 'prises_en_charge';

    protected $guarded = [];

    protected $casts = ['montant_demande' => 'float', 'montant_accorde' => 'float', 'expire_le' => 'date:Y-m-d', 'created_at' => 'datetime:Y-m-d H:i'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function entreprise()
    {
        return $this->belongsTo(Entreprise::class)->withTrashed();
    }
}
