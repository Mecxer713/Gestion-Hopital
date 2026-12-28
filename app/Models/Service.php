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
use Illuminate\Database\Eloquent\SoftDeletes;

/** Service de l'hôpital : pédiatrie, chirurgie, urgences... Le personnel, les chambres et les patients y sont affectés. */
class Service extends Model
{
    use BelongsToProprietaite, SoftDeletes;

    const TYPES = ['Clinique', 'Urgences', 'Bloc opératoire', 'Médico-technique', 'Administratif', 'Logistique'];

    protected $guarded = [];

    protected $casts = ['actif' => 'boolean'];

    public function personnel()
    {
        return $this->belongsToMany(User::class, 'service_user');
    }

    public function responsable()
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    /** Liste pour un menu déroulant. */
    public static function choix(): array
    {
        return self::where('actif', true)->orderBy('nom')->get(['id', 'nom'])->map(fn (self $s) => ['value' => $s->id, 'label' => $s->nom])->all();
    }
}
