<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Hospitalisation\Models;
use App\Models\Service;
use App\Models\Traits\BelongsToProprietaite;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Chambre extends Model
{
    use HasFactory;
    use SoftDeletes;
    use BelongsToProprietaite;

    protected $guarded = [];

    public function service()
    {
        return $this->belongsTo(Service::class);
    }
}
