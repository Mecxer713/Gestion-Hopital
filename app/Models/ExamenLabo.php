<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Models;

use App\Models\Traits\BelongsToProprietaite;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class ExamenLabo extends Model
{
    use HasFactory;
    use SoftDeletes;
    use BelongsToProprietaite, LogsActivity;

    const STATUTS = ['En attente', 'En cours', 'Terminé', 'Annulé'];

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
    ];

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

    public function consultation()
    {
        return $this->belongsTo(Consultation::class);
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
