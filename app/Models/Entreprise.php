<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Traits\BelongsToProprietaite;

class Entreprise extends Model
{
    use BelongsToProprietaite;

    protected $guarded = [];

    //
}
