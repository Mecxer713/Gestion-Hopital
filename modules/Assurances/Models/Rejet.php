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
use Modules\Facturation\Models\Facture;
use Modules\Facturation\Models\ReleveEntreprise;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/** Facture d'un relevé que le payeur refuse de rembourser. */
class Rejet extends Model
{
    use BelongsToProprietaite, LogsActivity;

    const A_TRAITER = 'À traiter';

    const CONTESTE = 'Contesté';

    const ACCEPTE = 'Finalement remboursé';

    const PATIENT = 'Refacturé au patient';

    protected $table = 'rejets_payeurs';

    protected $guarded = [];

    protected $casts = ['montant' => 'float', 'created_at' => 'datetime:Y-m-d H:i'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function facture()
    {
        return $this->belongsTo(Facture::class);
    }

    public function releve()
    {
        return $this->belongsTo(ReleveEntreprise::class, 'releve_entreprise_id');
    }
}
