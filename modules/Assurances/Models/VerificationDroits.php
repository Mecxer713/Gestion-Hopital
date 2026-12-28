<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Assurances\Models;

use App\Models\Traits\BelongsToProprietaite;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Réponse du payeur sur les droits d'un patient. La plus récente fait foi, les autres restent en historique. */
class VerificationDroits extends Model
{
    use BelongsToProprietaite;

    const OUVERTS = 'Droits ouverts';

    const FERMES = 'Droits fermés';

    protected $table = 'verifications_droits';

    protected $guarded = [];

    protected $casts = ['created_at' => 'datetime:Y-m-d H:i'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
