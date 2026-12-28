<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Patients\Models;

use App\Models\Traits\BelongsToProprietaite;
use App\Modules\Extensions;
use App\Support\Numero;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Patient extends Model
{
    use HasFactory;
    use SoftDeletes;
    use BelongsToProprietaite, LogsActivity;

    const GROUPES_SANGUINS = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    /** Données de santé : à rendre visibles seulement pour le personnel soignant. */
    const CHAMPS_MEDICAUX = ['groupe_sanguin', 'allergies', 'antecedents'];

    protected $guarded = [];

    protected $hidden = self::CHAMPS_MEDICAUX;

    protected $casts = [
        'date_naissance' => 'date:Y-m-d',
        'date_naissance_estimee' => 'boolean',
        'ins_verifie_le' => 'date:Y-m-d',
        'complement' => 'array',
    ];

    protected static function booted(): void
    {
        static::saving(function (Patient $patient) {
            $patient->accorderAgeEtNaissance();

            // Un identifiant modifié doit être vérifié de nouveau sur la pièce.
            if ($patient->isDirty('ins')) {
                $patient->ins = Str::upper(preg_replace('/[\s\-.\/]+/', '', (string) $patient->ins)) ?: null;
                $patient->ins_verifie_le = $patient->isDirty('ins_verifie_le') && $patient->ins ? $patient->ins_verifie_le : null;
            }

            if ($patient->isDirty('entreprise_id')) {
                $patient->entreprise = Entreprise::whereKey($patient->entreprise_id)->value('nom_entrep');
            }
        });

        static::creating(function (Patient $patient) {
            $patient->num_dossier ??= Numero::suivant($patient->proprietaite_id, 'patient', 'P', 'patients', 'num_dossier');
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /** L'âge suit la date de naissance, il ne vieillit plus en base. */
    protected function agePat(): Attribute
    {
        return Attribute::get(fn ($value, array $attributs) => ! empty($attributs['date_naissance'])
            ? (string) $this->anneesDepuis($attributs['date_naissance'])
            : $value);
    }

    /** « 8 mois » pour un nourrisson, « 34 ans » sinon. */
    public function ageTexte(): string
    {
        if ($this->date_naissance && ! $this->date_naissance_estimee && $this->date_naissance->gt(now()->subYears(2))) {
            return (int) $this->date_naissance->diffInMonths(now()) . ' mois';
        }

        return ($this->age_pat ?? '?') . ' ans';
    }

    private function accorderAgeEtNaissance(): void
    {
        $date = $this->attributes['date_naissance'] ?? null;
        $age = $this->attributes['age_pat'] ?? null;

        if ($date && $this->isDirty('date_naissance')) {
            $this->date_naissance_estimee = false;
        } else {
            $ancienne = $this->getRawOriginal('date_naissance');
            if (! $date && $ancienne && $this->getRawOriginal('date_naissance_estimee')) {
                $date = $ancienne; // le formulaire n'affiche pas une date estimée
            }
            if (is_numeric($age) && (! $date || ($this->isDirty('age_pat') && (int) $age !== $this->anneesDepuis($date)))) {
                $date = now()->subYears((int) $age)->toDateString();
                $this->date_naissance_estimee = true;
            }
            $this->attributes['date_naissance'] = $date;
        }

        if ($date) {
            $this->attributes['age_pat'] = (string) $this->anneesDepuis($date);
        }
    }

    private function anneesDepuis(string $date): int
    {
        return (int) Carbon::parse($date)->diffInYears(now());
    }

    // ─── Relations ───────────────────────────────────────────────────────────────

    /** Dernier choix du patient pour cet usage (SMS, Partage...) : true, false, ou null s'il n'a rien dit. */
    public function consent(string $objet): ?bool
    {
        return array_values(Extensions::appeler('patient.consentement', $this, $objet))[0] ?? null;
    }

    // Les autres modules ajoutent les leurs avec resolveRelationUsing (voir leur classe *Module).

    public function societe()
    {
        return $this->belongsTo(Entreprise::class, 'entreprise_id')->withTrashed();
    }
}
