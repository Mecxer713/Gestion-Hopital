<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Laboratoire\Models;

use App\Models\Traits\BelongsToProprietaite;
use App\Models\Traits\Validable;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Patients\Models\Patient;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class ExamenLabo extends Model
{
    use HasFactory;
    use SoftDeletes;
    use BelongsToProprietaite, LogsActivity;
    use Validable;

    const STATUTS = ['En attente', 'En cours', 'Terminé', 'Annulé'];

    const PRELEVEMENTS = ['Sang', 'Urine', 'Selles', 'Crachat', 'Pus', 'Liquide céphalo-rachidien', 'Prélèvement génital', 'Biopsie', 'Autre'];

    const TYPES = ['Hématologie', 'Biochimie', 'Microbiologie', 'Parasitologie', 'Immunologie', 'Autre'];

    protected $fillable = [
        'num_examen',
        'patient_id',
        'consultation_id',
        'modele_examen_id',
        'medecin_prescripteur',
        'type_examen',
        'description',
        'statut',
        'urgent',
        'prescripteur_id',
        'nature_prelevement',
        'preleve_le',
        'preleve_par_id',
        'valide_le',
        'valide_par_id',
    ];

    protected $casts = ['urgent' => 'boolean', 'preleve_le' => 'datetime:Y-m-d H:i'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function prescripteur()
    {
        return $this->belongsTo(User::class, 'prescripteur_id');
    }

    public function resultats()
    {
        return $this->hasMany(ResultatLabo::class);
    }

    public function modele()
    {
        return $this->belongsTo(ModeleExamen::class, 'modele_examen_id')->withTrashed();
    }
}
