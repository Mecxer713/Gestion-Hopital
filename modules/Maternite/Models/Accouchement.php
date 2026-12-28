<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Maternite\Models;

use App\Models\Traits\BelongsToProprietaite;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Accouchement extends Model
{
    use BelongsToProprietaite, LogsActivity;

    const CESARIENNE = 'Césarienne';

    const MODES = ['Voie basse', 'Voie basse avec aide', self::CESARIENNE];

    const DECEDEE = 'Décédée';

    const ETATS_MERE = ['Bon', 'Complications', self::DECEDEE];

    protected $guarded = [];

    protected $casts = ['date' => 'datetime:Y-m-d H:i'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function grossesse()
    {
        return $this->belongsTo(Grossesse::class);
    }

    public function enfants()
    {
        return $this->hasMany(NouveauNe::class)->orderBy('rang');
    }
}
