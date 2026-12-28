<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Models;

use App\Models\Traits\BelongsToProprietaite;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class SessionCaisse extends Model
{
    use BelongsToProprietaite, LogsActivity;

    protected $table = 'sessions_caisse';

    protected $guarded = [];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    protected $casts = [
        'ouverte_le' => 'datetime:Y-m-d H:i',
        'fermee_le' => 'datetime:Y-m-d H:i',
        'fonds' => 'array',
        'attendu' => 'array',
        'compte' => 'array',
        'ecart' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function paiements()
    {
        return $this->hasMany(Paiement::class);
    }
}
