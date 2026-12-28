<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Portail\Services;

use App\Models\User;
use App\Modules\Extensions;
use App\Services\SmsService;
use App\Support\DocumentPatient;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Patients\Models\Patient;
use Modules\Portail\Models\LienPatient;

class PortailService
{
    public function __construct(private SmsService $sms) {}

    /** @return array<string, DocumentPatient> */
    public function types(?User $user = null): array
    {
        return array_filter(Extensions::appeler('portail'), fn (DocumentPatient $d) => ! $user || $user->hasAnyRole($d->roles()));
    }

    /** @return array{0: LienPatient, 1: string, 2: bool} le lien, son adresse, et si le SMS est parti */
    public function creer(Patient $patient, string $type, int $document, bool $parSms, User $user): array
    {
        $source = $this->types($user)[$type] ?? throw ValidationException::withMessages(['document' => 'Vous ne pouvez pas envoyer ce type de document.']);
        if ($patient->consent('EnLigne') !== true) {
            throw ValidationException::withMessages(['document' => 'Notez d\'abord l\'accord du patient pour l\'accès à ses documents par un lien.']);
        }
        $modele = $source->trouver($document, $patient->id) ?? throw ValidationException::withMessages(['document' => 'Ce document n\'existe pas ou n\'est pas encore prêt.']);
        if ($parSms && (! $this->sms->actif() || $patient->consent('SMS') === false)) {
            throw ValidationException::withMessages(['sms' => $this->sms->actif() ? 'Le patient refuse les SMS.' : 'L\'envoi de SMS n\'est pas réglé sur ce serveur.']);
        }

        $jeton = Str::random(40);
        $lien = LienPatient::create([
            'proprietaite_id' => $patient->proprietaite_id, 'patient_id' => $patient->id, 'jeton' => hash('sha256', $jeton), 'type' => $type, 'document_id' => $modele->getKey(),
            'titre' => $source->resume($modele)['titre'], 'expire_le' => now()->addDays(config('portail.jours')), 'user_id' => $user->id,
        ]);
        $adresse = route('portail.ouvrir', $jeton);

        $envoye = false;
        if ($parSms) {
            try {
                // Rien de médical : le téléphone peut être lu par quelqu'un d'autre.
                $this->sms->envoyer($patient->tel_pat, "{$patient->proprietaite->nom_firme} : un document vous attend jusqu'au {$lien->expire_le->format('d/m/Y')}. {$adresse}");
                $lien->update(['envoi' => 'SMS']);
                $envoye = true;
            } catch (\Throwable $e) {
                Log::error("SMS du lien {$lien->id} : " . $e->getMessage());
            }
        }

        return [$lien, $adresse, $envoye];
    }

    public function parJeton(string $jeton): ?LienPatient
    {
        $lien = LienPatient::withoutGlobalScopes()->where('jeton', hash('sha256', $jeton))->first();

        return $lien?->utilisable() ? $lien : null;
    }

    /** Le patient prouve qui il est : date de naissance, ou numéro de dossier si elle n'est pas connue. */
    public function verifier(LienPatient $lien, string $reponse): bool
    {
        // Compté avant la comparaison : deux requêtes en même temps ne gagnent pas un essai.
        LienPatient::withoutGlobalScopes()->whereKey($lien->id)->where('essais', '<', config('portail.essais'))->toBase()->increment('essais') ?: abort(404);

        $patient = $lien->patient;
        $attendu = $this->parNaissance($patient) ? $patient->date_naissance->toDateString() : Str::upper($patient->num_dossier);
        if (! hash_equals($attendu, Str::upper(trim($reponse)))) {
            return false;
        }
        LienPatient::withoutGlobalScopes()->whereKey($lien->id)->toBase()->update(['essais' => 0]);
        $lien->refresh()->update(['ouvert_le' => $lien->ouvert_le ?? now()]);

        return true;
    }

    public function parNaissance(Patient $patient): bool
    {
        return $patient->date_naissance && ! $patient->date_naissance_estimee;
    }
}
