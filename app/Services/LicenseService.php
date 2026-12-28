<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Services;

use App\Models\License;
use App\Models\Proprietaite;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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

        $used = $proprietaite->consultations()->count();
        $limitReached = $used >= $limit;

        return [
            'has_license' => false,
            'limit_reached' => $limitReached,
            'used' => $used,
            'limit' => $limit
        ];
    }
}
