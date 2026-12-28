<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Imagerie\Models;

use App\Models\Traits\BelongsToProprietaite;
use App\Models\Traits\Validable;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Patients\Models\Patient;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class DemandeImagerie extends Model
{
    use BelongsToProprietaite, LogsActivity;
    use SoftDeletes;
    use Validable;

    const MODALITES = ['Radiographie', 'Échographie', 'Scanner', 'IRM', 'Mammographie', 'Autre'];

    const DEMANDE = 'Demandé';

    const REALISE = 'Réalisé';

    const INTERPRETE = 'Interprété';

    protected $table = 'demandes_imagerie';

    protected $guarded = [];

    protected $casts = ['urgent' => 'boolean', 'planifie_le' => 'datetime:Y-m-d H:i', 'realise_le' => 'datetime:Y-m-d H:i', 'interprete_le' => 'datetime:Y-m-d H:i', 'created_at' => 'datetime:Y-m-d H:i'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function images()
    {
        return $this->hasMany(ImageImagerie::class, 'demande_id')->orderBy('id');
    }

    public function prescripteurCompte()
    {
        return $this->belongsTo(User::class, 'prescripteur_id');
    }

    public function interprete()
    {
        return $this->belongsTo(User::class, 'interprete_par_id');
    }
}
