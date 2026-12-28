<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Proprietaite extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'license_expires_at' => 'date',
        'dateCreation'       => 'date',
        'financial_settings' => 'array',
        'fiscal_settings'    => 'array',
        'document_settings'  => 'array',
        'legal_settings'     => 'array',
        'bank_settings'      => 'array',
    ];

    protected $appends = ['logo_url'];

    // ─── Accessors ──────────────────────────────────────────────────────────────

    /**
     * Retourne l'URL du logo :
     *  - Logo personnalisé si défini et différent de default.png
     *  - Logo par défaut MediCare Pro sinon
     */
    public function getLogoUrlAttribute(): string
    {
        if ($this->logo && $this->logo !== 'default.png') {
            return asset('storage/' . $this->logo);
        }
        // Logo par défaut : initiale du nom de l'hôpital via ui-avatars
        $name = urlencode($this->nom_firme);
        return "https://ui-avatars.com/api/?name={$name}&background=3641f5&color=ffffff&size=128&bold=true&format=png";
    }

    // ─── Relations ──────────────────────────────────────────────────────────────

    public function licenses()
    {
        return $this->hasMany(License::class);
    }

    public function activeLicense()
    {
        return $this->hasOne(License::class)->where('status', 'active')->latest();
    }

    public function latestLicense()
    {
        return $this->hasOne(License::class)->latestOfMany();
    }

    public function consultations()
    {
        return $this->hasMany(Consultation::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    // ─── Helpers ────────────────────────────────────────────────────────────────

    public function hasValidLicense(): bool
    {
        $license = $this->activeLicense;
        if (!$license) return false;
        return $license->isValid();
    }

    public function hasCustomLogo(): bool
    {
        return $this->logo && $this->logo !== 'default.png';
    }
}
