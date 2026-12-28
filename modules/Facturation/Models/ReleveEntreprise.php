<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Models;

use App\Models\Traits\BelongsToProprietaite;
use Illuminate\Database\Eloquent\Model;
use Modules\Patients\Models\Entreprise;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class ReleveEntreprise extends Model
{
    use BelongsToProprietaite, LogsActivity;

    protected $table = 'releves_entreprise';

    protected $guarded = [];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    protected $casts = ['periode' => 'date:Y-m-d', 'regle_le' => 'date:Y-m-d'];

    public function entreprise()
    {
        return $this->belongsTo(Entreprise::class)->withTrashed();
    }

    public function lignes()
    {
        return $this->hasMany(FacturePayeur::class);
    }
}
