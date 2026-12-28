<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Portail\Models;

use App\Models\Traits\BelongsToProprietaite;
use Illuminate\Database\Eloquent\Model;
use Modules\Patients\Models\Patient;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class LienPatient extends Model
{
    use BelongsToProprietaite, LogsActivity;

    protected $table = 'liens_patient';

    protected $guarded = [];

    protected $hidden = ['jeton'];

    protected $appends = ['etat'];

    protected $casts = ['expire_le' => 'datetime:Y-m-d H:i', 'revoque_le' => 'datetime:Y-m-d H:i', 'ouvert_le' => 'datetime:Y-m-d H:i', 'created_at' => 'datetime:Y-m-d H:i'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['patient_id', 'titre', 'expire_le', 'revoque_le', 'ouvert_le', 'envoi'])->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function getEtatAttribute(): string
    {
        return match (true) {
            $this->revoque_le !== null => 'Coupé',
            $this->essais >= config('portail.essais') => 'Bloqué',
            $this->expire_le->isPast() => 'Expiré',
            $this->ouvert_le !== null => 'Ouvert',
            default => 'Actif',
        };
    }

    public function utilisable(): bool
    {
        return in_array($this->etat, ['Actif', 'Ouvert'], true);
    }
}
