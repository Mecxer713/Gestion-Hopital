<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Laboratoire\Models;

use App\Models\Traits\BelongsToProprietaite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ModeleExamen extends Model
{
    use BelongsToProprietaite, SoftDeletes;

    protected $table = 'modeles_examen';

    protected $guarded = [];

    public function parametres()
    {
        return $this->hasMany(ModeleExamenParametre::class)->orderBy('id');
    }
}
