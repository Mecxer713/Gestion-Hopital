<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Soins\Models;

use App\Models\Traits\BelongsToProprietaite;
use App\Modules\Extensions;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Patients\Models\Patient;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Ordonnance extends Model
{
    use HasFactory;
    use SoftDeletes;
    use BelongsToProprietaite, LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    protected $guarded = [];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function lignes()
    {
        return $this->hasMany(OrdonnanceLigne::class)->orderBy('id');
    }

    /** Raison pour laquelle elle ne change plus, donnée par un autre module, ou null. */
    public function verrou(): ?string
    {
        return array_values(Extensions::appeler('ordonnance.verrou', $this))[0] ?? null;
    }

    public function estVerrouillee(): bool
    {
        return $this->verrou() !== null;
    }
}
