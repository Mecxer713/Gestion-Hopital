<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Maternite\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/** Visite avant ou après l'accouchement. Le cloisonnement vient de la grossesse. */
class SuiviGrossesse extends Model
{
    use LogsActivity;

    const TYPES = ['Prénatale', 'Postnatale'];

    const ALBUMINURIE = ['Négative', 'Traces', '+', '++', '+++'];

    protected $table = 'suivis_grossesse';

    protected $guarded = [];

    protected $casts = ['date' => 'date:Y-m-d', 'prochaine_visite' => 'date:Y-m-d', 'poids' => 'float'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function grossesse()
    {
        return $this->belongsTo(Grossesse::class);
    }

    public function auteur()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
