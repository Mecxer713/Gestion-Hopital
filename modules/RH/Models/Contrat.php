<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\RH\Models;

use App\Models\Traits\BelongsToProprietaite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Administration\Models\Agent;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Contrat extends Model
{
    use BelongsToProprietaite, LogsActivity;

    const TYPES = ['Durée indéterminée', 'Durée déterminée', 'Vacation', 'Stage', 'Détachement'];

    protected $guarded = [];

    protected $casts = ['debut' => 'date:Y-m-d', 'fin' => 'date:Y-m-d'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function scopeEnCours(Builder $query): Builder
    {
        $jour = today()->toDateString();

        return $query->where('debut', '<=', $jour)->where(fn ($q) => $q->whereNull('fin')->orWhere('fin', '>=', $jour));
    }

    public function agent()
    {
        return $this->belongsTo(Agent::class)->withTrashed();
    }
}
