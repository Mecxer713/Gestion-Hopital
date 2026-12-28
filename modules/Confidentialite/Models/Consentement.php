<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Confidentialite\Models;

use App\Models\Traits\BelongsToProprietaite;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/** Choix du patient. Un changement d'avis s'ajoute : le plus récent compte. */
class Consentement extends Model
{
    use BelongsToProprietaite, LogsActivity;

    const OBJETS = [
        'Traitement' => 'Tenue de son dossier sur ordinateur',
        'Partage' => 'Partage de son dossier avec un autre hôpital',
        'SMS' => 'Envoi de SMS',
        'EnLigne' => 'Accès à ses documents par un lien',
    ];

    const MODES = ['Signé', 'Oral', 'Représentant légal'];

    protected $guarded = [];

    protected $casts = ['accorde' => 'boolean', 'created_at' => 'datetime:Y-m-d H:i'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
