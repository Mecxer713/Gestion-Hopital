<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Confidentialite\Models;

use App\Models\Traits\BelongsToProprietaite;
use Illuminate\Database\Eloquent\Model;
use LogicException;
use Modules\Patients\Models\Patient;

/** Qui a ouvert ou modifié un dossier. Une ligne s'ajoute et ne change jamais. */
class AccesDossier extends Model
{
    use BelongsToProprietaite;

    public $timestamps = false;

    protected $table = 'acces_dossiers';

    protected $guarded = [];

    protected $casts = ['le' => 'datetime:Y-m-d H:i'];

    protected static function booted(): void
    {
        $refuser = fn () => throw new LogicException('Le journal des accès ne se modifie pas.');
        static::updating($refuser);
        static::deleting($refuser);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }
}
