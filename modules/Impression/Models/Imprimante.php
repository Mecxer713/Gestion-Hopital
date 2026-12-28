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

class Imprimante extends Model
{
    use BelongsToProprietaite;

    const MODES = ['navigateur' => 'Par le navigateur de l\'ordinateur', 'zpl' => 'Étiqueteuse du réseau (ZPL)', 'pdf' => 'Imprimante du réseau (PDF direct)'];

    protected $guarded = [];

    protected $casts = ['actif' => 'boolean'];

    /** Le serveur peut lui parler sans passer par le navigateur. */
    public function directe(): bool
    {
        return $this->actif && $this->mode !== 'navigateur' && $this->adresse && config('impression.reseau');
    }
}
