<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Urgences\Models;

use App\Models\Traits\BelongsToProprietaite;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Patients\Models\Patient;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/** Passage d'un patient aux urgences ou en consultation, de l'arrivée à la sortie. */
class Passage extends Model
{
    use BelongsToProprietaite, LogsActivity;

    /** File => lettre du numéro d'appel. */
    const FILES = ['Urgences' => 'U', 'Consultation' => 'C'];

    const ATTENTE = 'En attente';

    const EN_COURS = 'En cours';

    const TERMINE = 'Terminé';

    const DECES = 'Décès';

    const ORIENTATIONS = ['Retour à domicile', 'Hospitalisation', 'Transfert', 'Parti sans soins', self::DECES];

    /** Mesure => [libellé, unité, minimum, maximum] : hors de ces bornes, c'est une faute de frappe. */
    const CONSTANTES = [
        'ta_systolique' => ['Tension, maximum', 'mmHg', 30, 300],
        'ta_diastolique' => ['Tension, minimum', 'mmHg', 10, 200],
        'pouls' => ['Pouls', '/min', 10, 300],
        'respiration' => ['Respiration', '/min', 3, 120],
        'temperature' => ['Température', '°C', 25, 45],
        'saturation' => ['Saturation en oxygène', '%', 20, 100],
        'glasgow' => ['Score de Glasgow', '/15', 3, 15],
        'douleur' => ['Douleur', '/10', 0, 10],
        'poids' => ['Poids', 'kg', 0.3, 350],
    ];

    protected $guarded = [];

    /** Réservé au personnel soignant. */
    protected $hidden = ['constantes', 'compte_rendu'];

    protected $casts = [
        'constantes' => 'array', 'jour' => 'date:Y-m-d', 'arrive_le' => 'datetime:Y-m-d H:i', 'trie_le' => 'datetime:Y-m-d H:i', 'appele_le' => 'datetime:Y-m-d H:i:s',
        'pris_en_charge_le' => 'datetime:Y-m-d H:i', 'sorti_le' => 'datetime:Y-m-d H:i',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function soignant()
    {
        return $this->belongsTo(User::class, 'soignant_id');
    }

    /** Du plus grave au moins grave, puis par ordre d'arrivée. Un patient non trié passe juste après le niveau 2. */
    public function scopeParPriorite(Builder $query): Builder
    {
        return $query->orderByRaw('coalesce(niveau * 2, 5)')->orderBy('arrive_le')->orderBy('id');
    }
}
