<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Models;

use App\Models\Traits\BelongsToProprietaite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Patients\Models\Entreprise;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Tarif extends Model
{
    use BelongsToProprietaite, LogsActivity;
    use SoftDeletes;

    protected $table = 'tarifs';

    protected $guarded = [];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    const CATEGORIES = ['Consultation', 'Hospitalisation', 'Laboratoire', 'Imagerie', 'Pharmacie', 'Soins', 'Urgences', 'Bloc opératoire', 'Acte', 'Autre'];

    protected $casts = ['actif' => 'boolean'];

    /** Programme public qui paie cette prestation en entier. */
    public function programme()
    {
        return $this->belongsTo(Entreprise::class, 'programme_id')->withTrashed();
    }
}
