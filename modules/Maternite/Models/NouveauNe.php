<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Maternite\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Patients\Models\Patient;

/** Le cloisonnement vient de l'accouchement. */
class NouveauNe extends Model
{
    const VIVANT = 'Vivant';

    const ETATS = [self::VIVANT, 'Mort-né'];

    protected $table = 'nouveau_nes';

    protected $guarded = [];

    public function accouchement()
    {
        return $this->belongsTo(Accouchement::class);
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }
}
