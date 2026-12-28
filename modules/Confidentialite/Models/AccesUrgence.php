<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Confidentialite\Models;

use App\Models\Traits\BelongsToProprietaite;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use LogicException;
use Modules\Patients\Models\Patient;

/** « Bris de glace » : un soignant ouvre, avec un motif, le dossier d'un patient hors de son service. */
class AccesUrgence extends Model
{
    use BelongsToProprietaite;

    /** Durée d'un accès, en heures. */
    const HEURES = 4;

    protected $table = 'acces_urgence';

    protected $guarded = [];

    protected $casts = ['expire_le' => 'datetime:Y-m-d H:i', 'created_at' => 'datetime:Y-m-d H:i'];

    protected static function booted(): void
    {
        $refuser = fn () => throw new LogicException('Un accès d\'urgence ne se modifie pas.');
        static::updating($refuser);
        static::deleting($refuser);
    }

    public static function ouvert(User $user, Patient $patient): bool
    {
        return self::where(['user_id' => $user->id, 'patient_id' => $patient->id])->where('expire_le', '>', now())->exists();
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
