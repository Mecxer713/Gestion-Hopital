<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Transferts\Models;

use App\Models\Proprietaite;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Patients\Models\Patient;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/** Dossier envoyé à un autre hôpital. Seuls les deux hôpitaux concernés le voient. */
class Transfert extends Model
{
    use LogsActivity;

    const ENVOYE = 'Envoyé';

    const ACCEPTE = 'Accepté';

    const REFUSE = 'Refusé';

    const ANNULE = 'Annulé';

    const ACCORD = 'Accord du patient';

    const VITAL = 'Urgence vitale';

    protected $guarded = [];

    protected $casts = ['urgent' => 'boolean', 'dossier' => 'encrypted:array', 'repondu_le' => 'datetime:Y-m-d H:i', 'created_at' => 'datetime:Y-m-d H:i'];

    protected $hidden = ['dossier'];

    protected static function booted(): void
    {
        static::addGlobalScope('hopitaux', function (Builder $query) {
            if ($hopital = Tenant::id()) {
                $query->where(fn ($q) => $q->where('transferts.proprietaite_id', $hopital)
                    // Un envoi annulé disparaît chez le destinataire.
                    ->orWhere(fn ($q) => $q->where('transferts.destination_id', $hopital)->where('transferts.statut', '!=', self::ANNULE)));
            } elseif (auth()->check()) {
                $query->whereRaw('1 = 0');
            }
        });
    }

    /** Le dossier copié reste hors du journal d'audit. */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['destination_id', 'patient_id', 'patient_destination_id', 'motif', 'base_accord', 'statut', 'reponse'])->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function proprietaite()
    {
        return $this->belongsTo(Proprietaite::class);
    }

    public function destination()
    {
        return $this->belongsTo(Proprietaite::class, 'destination_id');
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function recuIci(): bool
    {
        return $this->destination_id === Tenant::id();
    }
}
