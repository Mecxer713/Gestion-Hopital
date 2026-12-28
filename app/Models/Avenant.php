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
use LogicException;

/** Rectificatif d'une pièce validée. La pièce ne change plus ; l'avenant s'y ajoute et ne change pas non plus. */
class Avenant extends Model
{
    use BelongsToProprietaite;

    protected $guarded = [];

    protected $casts = ['created_at' => 'datetime:Y-m-d H:i'];

    protected static function booted(): void
    {
        $refuser = fn () => throw new LogicException('Un avenant ne se modifie pas.');
        static::updating($refuser);
        static::deleting($refuser);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
