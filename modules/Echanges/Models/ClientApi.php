<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Echanges\Models;

use App\Models\Traits\BelongsToProprietaite;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/** Logiciel extérieur autorisé à lire des dossiers de cet hôpital. */
class ClientApi extends Model
{
    use BelongsToProprietaite, LogsActivity;

    protected $table = 'clients_api';

    protected $guarded = [];

    protected $hidden = ['jeton'];

    protected $casts = ['ressources' => 'array', 'expire_le' => 'date:Y-m-d', 'revoque_le' => 'datetime:Y-m-d H:i', 'utilise_le' => 'datetime:Y-m-d H:i'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['nom', 'ressources', 'expire_le', 'revoque_le'])->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public static function parJeton(?string $jeton): ?self
    {
        $client = $jeton ? self::withoutGlobalScopes()->where('jeton', hash('sha256', $jeton))->whereNull('revoque_le')->first() : null;

        return $client && (! $client->expire_le || $client->expire_le->endOfDay()->isFuture()) ? $client : null;
    }
}
