<?php

namespace App\Models\Traits;

use App\Models\Proprietaite;
use Illuminate\Database\Eloquent\Builder;

trait BelongsToProprietaite
{
    protected static function bootBelongsToProprietaite()
    {
        static::addGlobalScope('proprietaite', function (Builder $builder) {
            if (auth()->check()) {
                $user = auth()->user();
                if ($user->hasRole('SuperAdmin')) {
                    if (session()->has('selected_hospital_id')) {
                        $builder->where('proprietaite_id', session('selected_hospital_id'));
                    }
                } elseif ($user->proprietaite_id) {
                    $builder->where('proprietaite_id', $user->proprietaite_id);
                }
            }
        });

        static::creating(function ($model) {
            if (auth()->check()) {
                $user = auth()->user();
                if ($user->hasRole('SuperAdmin')) {
                    if (session()->has('selected_hospital_id') && empty($model->proprietaite_id)) {
                        $model->proprietaite_id = session('selected_hospital_id');
                    }
                } elseif ($user->proprietaite_id && empty($model->proprietaite_id)) {
                    $model->proprietaite_id = $user->proprietaite_id;
                }
            }
        });
    }

    public function proprietaite()
    {
        return $this->belongsTo(Proprietaite::class, 'proprietaite_id');
    }
}
