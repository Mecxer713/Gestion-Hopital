<?php

namespace App\Models\Traits;

use App\Models\Proprietaite;
use Illuminate\Database\Eloquent\Builder;

trait BelongsToProprietaite
{
    protected static function bootBelongsToProprietaite()
    {
        static::addGlobalScope('proprietaite', function (Builder $builder) {
            if (auth()->check() && !auth()->user()->hasRole('SuperAdmin') && auth()->user()->proprietaite_id) {
                $builder->where('proprietaite_id', auth()->user()->proprietaite_id);
            }
        });

        static::creating(function ($model) {
            if (auth()->check() && !auth()->user()->hasRole('SuperAdmin') && auth()->user()->proprietaite_id && !$model->proprietaite_id) {
                $model->proprietaite_id = auth()->user()->proprietaite_id;
            }
        });
    }

    public function proprietaite()
    {
        return $this->belongsTo(Proprietaite::class, 'proprietaite_id');
    }
}
