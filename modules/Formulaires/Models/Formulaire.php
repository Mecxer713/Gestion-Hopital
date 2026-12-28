<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Formulaires\Models;

use App\Models\Traits\BelongsToProprietaite;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Formulaire extends Model
{
    use BelongsToProprietaite, LogsActivity;

    /** Champs ajoutés au dossier administratif de chaque patient. */
    const DOSSIER = 'dossier';

    protected $guarded = [];

    protected $casts = ['champs' => 'array', 'clinique' => 'boolean', 'actif' => 'boolean'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
