<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Diagnostics\Models;

use App\Models\Traits\BelongsToProprietaite;
use Illuminate\Database\Eloquent\Model;

/** Catalogue de l'hôpital, codé d'après la CIM-10 de l'OMS. */
class CodeDiagnostic extends Model
{
    use BelongsToProprietaite;

    protected $table = 'codes_diagnostic';

    protected $guarded = [];

    protected $casts = ['a_declarer' => 'boolean', 'actif' => 'boolean'];
}
