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
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Patients\Models\Entreprise;
use Modules\Patients\Models\Patient;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/** Droit d'un patient chez un payeur : assurance, mutuelle, caisse publique, employeur. */
class Couverture extends Model
{
    use BelongsToProprietaite, LogsActivity;
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = ['taux' => 'float', 'debut' => 'date:Y-m-d', 'fin' => 'date:Y-m-d'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function scopeValides(Builder $query): Builder
    {
        $jour = today()->toDateString();

        return $query->where(fn ($q) => $q->whereNull('debut')->orWhere('debut', '<=', $jour))
            ->where(fn ($q) => $q->whereNull('fin')->orWhere('fin', '>=', $jour));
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
