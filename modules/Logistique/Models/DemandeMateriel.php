<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Logistique\Models;

use App\Models\Service;
use App\Models\Traits\BelongsToProprietaite;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Modules\Stock\Models\Produit;

class DemandeMateriel extends Model
{
    use BelongsToProprietaite;

    const EN_ATTENTE = 'En attente';

    const SERVIE = 'Servie';

    const PARTIELLE = 'Servie en partie';

    const REFUSEE = 'Refusée';

    protected $table = 'demandes_materiel';

    protected $guarded = [];

    protected $casts = ['traitee_le' => 'datetime:Y-m-d H:i', 'created_at' => 'datetime:Y-m-d H:i'];

    public function service()
    {
        return $this->belongsTo(Service::class)->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function produits()
    {
        return $this->belongsToMany(Produit::class, 'demande_materiel_lignes')->withTrashed()->withPivot('id', 'demandee', 'servie');
    }
}
