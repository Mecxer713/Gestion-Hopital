<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Pharmacie\Models;

use App\Models\Traits\BelongsToProprietaite;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Modules\Facturation\Models\Facture;
use Modules\Soins\Models\Ordonnance;
use Modules\Stock\Models\MouvementStock;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Delivrance extends Model
{
    use BelongsToProprietaite, LogsActivity;

    protected $table = 'delivrances';

    protected $guarded = [];

    protected $casts = ['annulee_le' => 'datetime:Y-m-d H:i'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function ordonnance()
    {
        return $this->belongsTo(Ordonnance::class)->withTrashed();
    }

    public function facture()
    {
        return $this->belongsTo(Facture::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function mouvements()
    {
        return $this->hasMany(MouvementStock::class);
    }
}
