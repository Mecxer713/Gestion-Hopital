<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Logistique\Models;

use App\Models\Service;
use App\Models\Traits\BelongsToProprietaite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Equipement extends Model
{
    use BelongsToProprietaite, LogsActivity, SoftDeletes;

    const CATEGORIES = ['Biomédical', 'Informatique', 'Énergie', 'Mobilier', 'Véhicule', 'Autre'];

    const EN_SERVICE = 'En service';

    const EN_PANNE = 'En panne';

    const STATUTS = [self::EN_SERVICE, self::EN_PANNE, 'Réformé'];

    protected $guarded = [];

    protected $casts = ['acquis_le' => 'date:Y-m-d', 'garantie_fin' => 'date:Y-m-d'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function service()
    {
        return $this->belongsTo(Service::class)->withTrashed();
    }

    public function maintenances()
    {
        return $this->hasMany(Maintenance::class);
    }
}
