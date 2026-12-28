<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Impression\Models;

use App\Models\Traits\BelongsToProprietaite;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class ModeleEtiquette extends Model
{
    use BelongsToProprietaite, LogsActivity;

    /** Ce qu'on peut poser sur une étiquette. */
    const ELEMENTS = ['texte' => 'Texte', 'code128' => 'Code-barres', 'qr' => 'QR code', 'logo' => 'Logo', 'trait' => 'Trait ou cadre'];

    protected $table = 'modeles_etiquettes';

    protected $guarded = [];

    protected $casts = ['elements' => 'array', 'defaut' => 'boolean', 'largeur' => 'float', 'hauteur' => 'float'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
