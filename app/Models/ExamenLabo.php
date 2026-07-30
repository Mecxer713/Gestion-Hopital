<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExamenLabo extends Model
{
    use HasFactory;

    protected $fillable = [
        'num_examen',
        'patient_id',
        'consultation_id',
        'medecin_prescripteur',
        'type_examen',
        'description',
        'statut',
    ];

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
}
