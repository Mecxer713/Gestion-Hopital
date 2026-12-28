<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Patients\Models;

use App\Models\Traits\BelongsToProprietaite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Entreprise extends Model
{
    use BelongsToProprietaite, LogsActivity;
    use SoftDeletes;

    const TYPES = ['Entreprise', 'Assurance', 'Mutuelle', 'Caisse publique', 'Programme public'];

    /** Payeurs publics qui peuvent couvrir une prestation entière (gratuité). */
    const PROGRAMMES = ['Caisse publique', 'Programme public'];

    protected $table = 'entreprises';

    protected $guarded = [];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    protected $casts = ['actif' => 'boolean', 'taux_prise_en_charge' => 'float'];

    public function patients()
    {
        return $this->hasMany(Patient::class);
    }
}
