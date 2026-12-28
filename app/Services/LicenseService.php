<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Services;

use App\Models\License;
use App\Modules\Extensions;
use App\Models\Proprietaite;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class LicenseService
{
    /**
     * Generate a new unique license key.
     */
    public function generateLicense(int $maxUsers = 10, int $maxPatients = 1000, ?Carbon $expiresAt = null)
    {
        return License::create([
            'key' => strtoupper(Str::random(16)),
            'status' => 'active',
            'expires_at' => $expiresAt,
            'max_users' => $maxUsers,
            'max_patients' => $maxPatients,
        ]);
    }

    /**
     * Activate a license for a given company (Proprietaite)
     */
    public function activateLicense(Proprietaite $proprietaite, string $key)
    {
        return DB::transaction(function () use ($proprietaite, $key) {
            // Verrou : une clé ne peut pas être activée par deux hôpitaux à la fois.
            $license = License::where('key', trim($key))
                ->whereNull('proprietaite_id')
                ->lockForUpdate()
                ->first();

            if (! $license?->isValid()) {
                return false;
            }

            // Les licences révoquées gardent leur statut et leur motif.
            $proprietaite->licenses()->where('status', 'active')->update(['status' => 'expired']);

            $license->update([
                'proprietaite_id' => $proprietaite->id,
                'activation_date' => now(),
            ]);

            return true;
        });
    }

    /**
     * Revoke a license
     */
    public function revokeLicense(License $license, string $reason)
    {
        return $license->update([
            'status' => 'revoked',
            'revocation_reason' => $reason
        ]);
    }

    /**
     * Renew a license
     */
    public function renewLicense(License $license, Carbon $newExpiryDate)
    {
        return $license->update([
            'status' => 'active',
            'expires_at' => $newExpiryDate,
            'revocation_reason' => null
        ]);
    }

    /** Comptes et patients utilisés, avec les limites de la licence active (null : pas de limite). */
    public function usage(Proprietaite $proprietaite): array
    {
        $licence = $proprietaite->hasValidLicense() ? $proprietaite->activeLicense : null;

        return [
            'utilisateurs' => ['utilise' => $proprietaite->users()->count(), 'limite' => $licence?->max_users],
            'patients' => ['utilise' => array_sum(Extensions::appeler('licence.patients', $proprietaite->id)), 'limite' => $licence?->max_patients],
        ];
    }

    /** Refuse un compte de trop. Les patients, eux, ne sont jamais refusés. */
    public function exigerPlaceUtilisateur(Proprietaite $proprietaite): void
    {
        Proprietaite::lockForUpdate()->find($proprietaite->id);
        ['utilise' => $utilise, 'limite' => $limite] = $this->usage($proprietaite)['utilisateurs'];

        if ($limite !== null && $utilise >= $limite) {
            throw ValidationException::withMessages([
                'email' => "Votre licence permet {$limite} comptes et ils sont tous utilisés. Supprimez un agent parti ou augmentez la licence.",
            ]);
        }
    }

    public function checkConsultationLimit(Proprietaite $proprietaite): array
    {
        $hasLicense = $proprietaite->hasValidLicense();
        $limit = 50;
        
        if ($hasLicense) {
            return [
                'has_license' => true,
                'limit_reached' => false,
                'used' => 0,
                'limit' => 0
            ];
        }

        $used = array_sum(Extensions::appeler('licence.consultations', $proprietaite->id));
        $limitReached = $used >= $limit;

        return [
            'has_license' => false,
            'limit_reached' => $limitReached,
            'used' => $used,
            'limit' => $limit
        ];
    }
}
