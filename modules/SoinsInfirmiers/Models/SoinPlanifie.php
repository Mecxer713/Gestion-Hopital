<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\SoinsInfirmiers\Models;

use App\Models\Traits\BelongsToProprietaite;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Patients\Models\Patient;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class SoinPlanifie extends Model
{
    use BelongsToProprietaite, LogsActivity;

    const TYPES = ['Médicament', 'Injection', 'Perfusion', 'Pansement', 'Surveillance', 'Hygiène et confort', 'Prélèvement', 'Autre'];

    const A_FAIRE = 'À faire';

    const FAIT = 'Fait';

    const NON_FAIT = 'Non fait';

    protected $table = 'soins_planifies';

    protected $guarded = [];

    protected $casts = ['prevu_le' => 'datetime:Y-m-d H:i', 'fait_le' => 'datetime:Y-m-d H:i'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function scopeAFaire(Builder $query): Builder
    {
        return $query->where('statut', self::A_FAIRE);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function faitPar()
    {
        return $this->belongsTo(User::class, 'fait_par_id');
    }
}
