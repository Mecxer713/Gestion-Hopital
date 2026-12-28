<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Impression\Models;

use App\Models\Service;
use App\Models\Traits\BelongsToProprietaite;
use Illuminate\Database\Eloquent\Model;

/** Ordinateur de l'hôpital : accueil, salle de soins, caisse 2... */
class Poste extends Model
{
    use BelongsToProprietaite;

    const COOKIE = 'poste';

    protected $guarded = [];

    /** Poste choisi dans ce navigateur, s'il appartient bien à cet hôpital. */
    public static function actuel(): ?self
    {
        $id = request()->cookie(self::COOKIE);

        return is_numeric($id) ? self::find((int) $id) : null;
    }

    public function service()
    {
        return $this->belongsTo(Service::class)->withTrashed();
    }
}
