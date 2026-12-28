<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Soins\Models;
use App\Models\Traits\BelongsToProprietaite;
use App\Models\Traits\Validable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Fiche extends Model
{
    use HasFactory;
    use SoftDeletes;
    use BelongsToProprietaite;
    use Validable;

    protected $guarded = [];

}
