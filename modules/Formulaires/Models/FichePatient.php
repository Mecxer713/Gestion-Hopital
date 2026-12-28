<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Formulaires\Models;

use App\Models\Traits\BelongsToProprietaite;
use App\Models\Traits\Validable;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Patients\Models\Patient;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class FichePatient extends Model
{
    use BelongsToProprietaite, LogsActivity, Validable;

    protected $table = 'fiches_patient';

    protected $guarded = [];

    protected $casts = ['champs' => 'array', 'valeurs' => 'array', 'clinique' => 'boolean', 'created_at' => 'datetime:Y-m-d H:i'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    /** L'accueil ne voit que les fiches administratives. */
    public function scopeVisiblesPar(Builder $query, User $user): Builder
    {
        return $query->when(! $user->estSoignant(), fn ($q) => $q->where('clinique', false));
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
