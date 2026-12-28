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
use Illuminate\Support\Carbon;
use Modules\Patients\Models\Patient;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Grossesse extends Model
{
    use BelongsToProprietaite, LogsActivity;

    const EN_COURS = 'En cours';

    const ACCOUCHEE = 'Accouchée';

    const INTERROMPUE = 'Interrompue';

    /** Durée d'une grossesse, comptée depuis le premier jour des dernières règles. */
    const JOURS = 280;

    protected $guarded = [];

    protected $casts = ['dernieres_regles' => 'date:Y-m-d', 'terme_prevu' => 'date:Y-m-d'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    public function suivis()
    {
        return $this->hasMany(SuiviGrossesse::class)->orderBy('date')->orderBy('id');
    }

    public function accouchement()
    {
        return $this->hasOne(Accouchement::class);
    }

    /** Âge de la grossesse à une date : « 28 semaines + 3 jours ». */
    public function age(?Carbon $date = null): string
    {
        $jours = max(0, self::JOURS - (int) ($date ?? today())->copy()->startOfDay()->diffInDays($this->terme_prevu, false));

        return intdiv($jours, 7) . ' semaines' . ($jours % 7 ? ' + ' . $jours % 7 . ' j' : '');
    }
}
