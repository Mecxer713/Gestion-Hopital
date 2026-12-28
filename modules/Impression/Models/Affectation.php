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

/** Quelle imprimante sert à quoi, et depuis quel poste. */
class Affectation extends Model
{
    use BelongsToProprietaite;

    public $timestamps = false;

    protected $table = 'affectations_impression';

    protected $guarded = [];

    public function imprimante()
    {
        return $this->belongsTo(Imprimante::class);
    }

    /** La règle la plus précise gagne : le poste d'abord, puis le document, puis le module. */
    public static function pour(string $module, string $objet, ?Poste $poste): ?Imprimante
    {
        return self::with('imprimante')
            ->where(fn ($q) => $q->whereNull('poste_id')->when($poste, fn ($q) => $q->orWhere('poste_id', $poste->id)))
            ->where(fn ($q) => $q->whereNull('module')->orWhere('module', $module))
            ->where(fn ($q) => $q->whereNull('objet')->orWhere('objet', $objet))
            ->whereHas('imprimante', fn ($q) => $q->where('actif', true))->get()
            ->sortByDesc(fn (self $a) => ($a->poste_id ? 4 : 0) + ($a->objet ? 2 : 0) + ($a->module ? 1 : 0))->first()?->imprimante;
    }
}
