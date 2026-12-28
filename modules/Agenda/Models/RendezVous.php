<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Agenda\Models;

use App\Models\Traits\BelongsToProprietaite;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Modules\Patients\Models\Patient;

class RendezVous extends Model
{
    use HasFactory;
    use SoftDeletes;
    use BelongsToProprietaite;

    protected $guarded = [];

    protected $casts = [
        'date_heure'     => 'datetime',
        'date_heure_fin' => 'datetime',
    ];

    // Statuts valides
    const STATUTS = ['Planifié', 'Confirmé', 'En cours', 'Terminé', 'Annulé', 'Absent'];

    // ─── Couleurs par statut ─────────────────────────────────────────────────────
    const STATUT_COLORS = [
        'Planifié' => ['bg' => '#dbeafe', 'border' => '#3b82f6', 'text' => '#1e40af'],
        'Confirmé' => ['bg' => '#d1fae5', 'border' => '#10b981', 'text' => '#065f46'],
        'En cours' => ['bg' => '#e8f4fb', 'border' => '#168acb', 'text' => '#0f4a6e'],
        'Terminé'  => ['bg' => '#ede9fe', 'border' => '#8b5cf6', 'text' => '#5b21b6'],
        'Annulé'   => ['bg' => '#fee2e2', 'border' => '#ef4444', 'text' => '#991b1b'],
        'Absent'   => ['bg' => '#f3f4f6', 'border' => '#9ca3af', 'text' => '#374151'],
    ];

    protected static function booted(): void
    {
        // Un rendez-vous déplacé mérite un nouveau rappel.
        static::updating(function (RendezVous $rdv) {
            if ($rdv->isDirty('date_heure')) {
                $rdv->rappel_sms_le = null;
            }
        });
    }

    // ─── Accessors ───────────────────────────────────────────────────────────────

    public function getColorAttribute(): array
    {
        return self::STATUT_COLORS[$this->statut] ?? self::STATUT_COLORS['Planifié'];
    }

    /**
     * Durée calculée en minutes.
     */
    public function getDurationMinutesAttribute(): int
    {
        if ($this->date_heure_fin) {
            return (int) $this->date_heure->diffInMinutes($this->date_heure_fin);
        }
        return 30; // durée par défaut
    }

    // ─── Relations ───────────────────────────────────────────────────────────────

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function medecin()
    {
        return $this->belongsTo(User::class, 'medecin_id');
    }

    // ─── Scopes ──────────────────────────────────────────────────────────────────

    public function scopeUpcoming($query, int $hours = 24)
    {
        return $query->whereBetween('date_heure', [now(), now()->addHours($hours)])
            ->whereNotIn('statut', ['Annulé', 'Terminé', 'Absent']);
    }

    public function scopeToday($query)
    {
        return $query->whereDate('date_heure', today());
    }

    public function scopeByMedecin($query, $medecinId)
    {
        return $query->when($medecinId, fn($q) => $q->where('medecin_id', $medecinId));
    }

    public function scopeByStatut($query, $statut)
    {
        return $query->when($statut, fn($q) => $q->where('statut', $statut));
    }

    public function scopeInRange($query, string $start, string $end)
    {
        return $query->whereBetween('date_heure', [
            Carbon::parse($start)->startOfDay(),
            Carbon::parse($end)->endOfDay(),
        ]);
    }
}
