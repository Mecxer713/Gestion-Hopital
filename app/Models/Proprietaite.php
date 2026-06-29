<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
class Proprietaite extends Model
{
    protected $guarded = [];

    protected $casts = [
        'license_expires_at' => 'date',
    ];

    public function licenses()
    {
        return $this->hasMany(License::class);
    }

    public function activeLicense()
    {
        return $this->hasOne(License::class)->where('status', 'active')->latest();
    }

    public function hasValidLicense()
    {
        $license = $this->activeLicense;
        if (!$license) return false;
        
        return $license->isValid();
    }

    public function consultations()
    {
        return $this->hasMany(Consultation::class);
    }
}
