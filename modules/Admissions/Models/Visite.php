<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Admissions\Models;

use App\Models\Service;
use App\Models\Traits\BelongsToProprietaite;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Patients\Models\Patient;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/** Une venue du patient, de l'accueil à la sortie. */
class Visite extends Model
{
    use BelongsToProprietaite, LogsActivity;

    const TYPES = ['Consultation', 'Urgence', 'Hospitalisation', 'Examens', 'Soins externes'];

    const MODES = ['À pied', 'Véhicule personnel', 'Ambulance', 'Transféré d\'un autre hôpital', 'Police ou pompiers'];

    const ISSUES = ['Retour à domicile', 'Hospitalisé', 'Transféré', 'Parti sans attendre', 'Décédé'];

    const EN_COURS = 'En cours';

    const TERMINEE = 'Terminée';

    const ANNULEE = 'Annulée';

    protected $guarded = [];

    protected $casts = ['arrivee_le' => 'datetime:Y-m-d H:i', 'sortie_le' => 'datetime:Y-m-d H:i'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function scopeEnCours(Builder $query): Builder
    {
        return $query->where('statut', self::EN_COURS);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function service()
    {
        return $this->belongsTo(Service::class)->withTrashed();
    }

    public function medecin()
    {
        return $this->belongsTo(User::class, 'medecin_id');
    }
}
