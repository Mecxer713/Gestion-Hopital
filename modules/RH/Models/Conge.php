<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\RH\Models;

use App\Models\Traits\BelongsToProprietaite;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Modules\Agenda\Models\Garde;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Conge extends Model
{
    use BelongsToProprietaite, LogsActivity;

    const ANNUEL = 'Congé annuel';

    const TYPES = [self::ANNUEL, 'Maladie', 'Maternité ou paternité', 'Formation', 'Événement familial', 'Sans solde'];

    const DEMANDE = 'Demandé';

    const ACCORDE = 'Accordé';

    const REFUSE = 'Refusé';

    const ANNULE = 'Annulé';

    protected $guarded = [];

    protected $casts = ['du' => 'date:Y-m-d', 'au' => 'date:Y-m-d', 'decide_le' => 'datetime:Y-m-d H:i'];

    protected $appends = ['jours'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    /** Jours calendaires, premier et dernier compris. */
    public function getJoursAttribute(): int
    {
        return (int) $this->du->diffInDays($this->au) + 1;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function decidePar()
    {
        return $this->belongsTo(User::class, 'decide_par_id');
    }

    public function garde()
    {
        return $this->belongsTo(Garde::class);
    }
}
