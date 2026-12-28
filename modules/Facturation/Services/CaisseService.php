<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Facturation\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Facturation\Models\Paiement;
use Modules\Facturation\Models\SessionCaisse;

class CaisseService
{
    public function courante(User $user): ?SessionCaisse
    {
        return SessionCaisse::where('user_id', $user->id)->whereNull('fermee_le')->first();
    }

    /** Caisse ouverte de l'agent, verrouillée : elle ne peut pas être clôturée pendant l'opération. */
    public function exiger(User $user, int $hopital): SessionCaisse
    {
        return SessionCaisse::where('user_id', $user->id)->where('proprietaite_id', $hopital)->whereNull('fermee_le')->lockForUpdate()->first()
            ?? throw ValidationException::withMessages(['caisse' => 'Ouvrez votre caisse avant de manipuler des espèces.']);
    }

    /** @param  array<string, float>  $fonds  montant de départ par devise */
    public function ouvrir(User $user, int $hopital, array $fonds): SessionCaisse
    {
        return DB::transaction(function () use ($user, $hopital, $fonds) {
            User::lockForUpdate()->find($user->id); // un double clic n'ouvre pas deux caisses
            if ($this->courante($user)) {
                throw ValidationException::withMessages(['caisse' => 'Votre caisse est déjà ouverte.']);
            }

            return SessionCaisse::create([
                'proprietaite_id' => $hopital,
                'user_id' => $user->id,
                'ouverte_le' => now(),
                'fonds' => $this->montants($fonds),
            ]);
        });
    }

    /** Fonds de départ plus espèces encaissées, par devise. @return array<string, float> */
    public function attendu(SessionCaisse $session): array
    {
        $attendu = $session->fonds ?? [];
        $recus = $session->paiements()->valides()->where('mode', Paiement::ESPECES)
            ->groupBy('devise_recue')->selectRaw('devise_recue, sum(montant_recu) as total')->toBase()->pluck('total', 'devise_recue');

        foreach ($recus as $devise => $total) {
            $attendu[$devise] = round(($attendu[$devise] ?? 0) + (float) $total, 2);
        }

        return $attendu;
    }

    /** @param  array<string, float>  $compte  espèces réellement comptées par devise */
    public function fermer(SessionCaisse $session, array $compte, ?string $note): SessionCaisse
    {
        return DB::transaction(function () use ($session, $compte, $note) {
            $session = SessionCaisse::lockForUpdate()->findOrFail($session->id);
            if ($session->fermee_le) {
                throw ValidationException::withMessages(['caisse' => 'Cette caisse est déjà clôturée.']);
            }

            $attendu = $this->attendu($session);
            $compte = $this->montants($compte);
            $manquantes = array_diff(array_keys($attendu), array_keys($compte));
            if ($manquantes) {
                throw ValidationException::withMessages(['compte' => 'Indiquez le montant compté en ' . implode(', ', $manquantes) . '.']);
            }

            $ecart = [];
            foreach ($compte as $devise => $montant) {
                $ecart[$devise] = round($montant - ($attendu[$devise] ?? 0), 2);
            }
            if (array_filter($ecart) && blank($note)) {
                throw ValidationException::withMessages(['note' => 'Expliquez l\'écart constaté avant de clôturer.']);
            }

            $session->update(['fermee_le' => now(), 'attendu' => $attendu, 'compte' => $compte, 'ecart' => $ecart, 'note' => $note]);

            return $session;
        });
    }

    private function montants(array $valeurs): array
    {
        return collect($valeurs)->filter(fn ($v) => $v !== null && $v !== '')->map(fn ($v) => round((float) $v, 2))->all();
    }
}
