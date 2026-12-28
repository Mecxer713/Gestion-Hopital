<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;

use Spatie\Permission\Traits\HasRoles;
use Laravel\Fortify\TwoFactorAuthenticatable;

#[Fillable(['name', 'email', 'password', 'proprietaite_id', 'avatar'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles, TwoFactorAuthenticatable;

    protected $appends = ['avatar_url'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** Personnel autorisé à lire les données de santé. */
    public function estSoignant(): bool
    {
        return $this->can('DMI:READ');
    }

    public function gereFinances(): bool
    {
        return $this->can('FACTURES:READ');
    }

    protected function email(): Attribute
    {
        return Attribute::set(fn (?string $value) => $value === null ? null : Str::lower($value));
    }

    public function getAvatarUrlAttribute()
    {
        if ($this->avatar) {
            return asset('storage/' . $this->avatar);
        }

        // Generate initials avatar
        return \App\Support\Initiale::image($this->name, '#e8f4fb', '#0f74ad');
    }

    public function services()
    {
        return $this->belongsToMany(Service::class, 'service_user');
    }

    /** Personnes d'un hôpital qui ont ce rôle, pour les listes de choix. */
    public static function duRole(string $role)
    {
        return self::role($role)->where('proprietaite_id', \App\Support\Tenant::id())->orderBy('name')->get(['id', 'name']);
    }

    public function proprietaite()
    {
        return $this->belongsTo(Proprietaite::class);
    }
}
