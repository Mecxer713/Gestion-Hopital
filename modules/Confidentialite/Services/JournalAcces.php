<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Confidentialite\Services;

use App\Models\User;
use Modules\Confidentialite\Models\AccesDossier;
use Modules\Patients\Models\Patient;

class JournalAcces
{
    /** Rouvrir la même page dans les dix minutes ne crée pas une nouvelle ligne. */
    private const MINUTES = 10;

    public function noter(Patient $patient, string $action, string $objet, string $acteur, ?User $user = null, ?string $ip = null): void
    {
        $ligne = [
            'proprietaite_id' => $patient->proprietaite_id, 'patient_id' => $patient->id, 'user_id' => $user?->id,
            'acteur' => $acteur, 'role' => $user?->roles->map(fn ($r) => $r->libelle ?? $r->name)->join(', '), 'action' => $action, 'objet' => $objet,
        ];
        if ($action === 'Consultation' && AccesDossier::where($ligne)->where('le', '>', now()->subMinutes(self::MINUTES))->exists()) {
            return;
        }

        AccesDossier::create([...$ligne, 'ip' => $ip, 'le' => now()]);
    }
}
