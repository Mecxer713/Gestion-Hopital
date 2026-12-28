<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\Traits\BelongsToProprietaite;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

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

    public function delivrances()
    {
        return $this->hasMany(Delivrance::class)->latest('id');
    }

    /** Dès qu'un médicament est sorti du stock, l'ordonnance ne change plus. */
    public function estVerrouillee(): bool
    {
        return $this->delivrances()->whereNull('annulee_le')->exists();
    }
}
