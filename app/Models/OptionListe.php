<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Models;

use App\Models\Traits\BelongsToProprietaite;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/** Réglage d'un hôpital sur une liste de choix : une option ajoutée, masquée ou déplacée. */
class OptionListe extends Model
{
    use BelongsToProprietaite, LogsActivity;

    protected $table = 'options_listes';

    protected $guarded = [];

    protected $casts = ['ajoutee' => 'boolean', 'actif' => 'boolean', 'ordre' => 'integer'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['liste', 'valeur', 'actif'])->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
