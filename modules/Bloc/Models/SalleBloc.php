<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Bloc\Models;

use App\Models\Service;
use App\Models\Traits\BelongsToProprietaite;
use Illuminate\Database\Eloquent\Model;

class SalleBloc extends Model
{
    use BelongsToProprietaite;

    protected $table = 'salles_bloc';

    protected $guarded = [];

    protected $casts = ['actif' => 'boolean'];

    public function service()
    {
        return $this->belongsTo(Service::class)->withTrashed();
    }
}
