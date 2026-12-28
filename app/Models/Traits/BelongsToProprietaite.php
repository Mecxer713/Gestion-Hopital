<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Models\Traits;

use App\Models\Proprietaite;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;

trait BelongsToProprietaite
{
    protected static function bootBelongsToProprietaite()
    {
        static::addGlobalScope('proprietaite', function (Builder $builder) {
            if (! auth()->check() && ! Tenant::estImpose()) {
                return; // console, files d'attente
            }

            $column = $builder->getModel()->qualifyColumn('proprietaite_id');

            if ($tenantId = Tenant::id()) {
                $builder->where($column, $tenantId);
            } elseif (! auth()->user()->hasRole('SuperAdmin')) {
                // Un compte sans hôpital ne doit voir aucune donnée.
                $builder->whereRaw('1 = 0');
            }
        });

        static::creating(function ($model) {
            if (Tenant::estImpose()) {
                $model->proprietaite_id = Tenant::id();

                return;
            }
            if (! auth()->check()) {
                return;
            }

            if (auth()->user()->hasRole('SuperAdmin')) {
                $model->proprietaite_id ??= Tenant::id();
            } else {
                // Jamais d'écriture dans un autre hôpital que le sien.
                $model->proprietaite_id = Tenant::id();
            }

            abort_unless($model->proprietaite_id, 403, 'Aucun hôpital associé à votre compte.');
        });
    }

    public function proprietaite()
    {
        return $this->belongsTo(Proprietaite::class, 'proprietaite_id');
    }
}
