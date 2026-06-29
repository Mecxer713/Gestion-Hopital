<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    protected $guarded = [];

    public function patients()
    {
        return $this->hasMany(Patient::class);
    }

    public function consultations()
    {
        return $this->hasMany(Consultation::class);
    }

    public function agents()
    {
        return $this->hasMany(Agent::class);
    }

    public function produits()
    {
        return $this->hasMany(Produit::class);
    }
}
