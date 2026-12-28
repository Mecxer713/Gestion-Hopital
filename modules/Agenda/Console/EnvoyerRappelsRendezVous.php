<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Agenda\Console;

use App\Services\SmsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Modules\Agenda\Models\RendezVous;

class EnvoyerRappelsRendezVous extends Command
{
    protected $signature = 'rendezvous:rappels';

    protected $description = 'Envoie par SMS le rappel des rendez-vous proches, tous hôpitaux confondus';

    public function handle(SmsService $sms): int
    {
        if (! $sms->actif()) {
            $this->info('Aucun service SMS configuré (SMS_DRIVER).');

            return self::SUCCESS;
        }

        $envoyes = $echecs = 0;
        $rendezVous = RendezVous::with('patient', 'proprietaite')
            ->whereNull('rappel_sms_le')
            ->whereIn('statut', ['Planifié', 'Confirmé'])
            ->whereBetween('date_heure', [now()->addHour(), now()->addHours(config('sms.heures_avant'))])
            ->lazyById(100);

        foreach ($rendezVous as $rdv) {
            if (! $rdv->patient?->tel_pat || ! $sms->normaliser($rdv->patient->tel_pat)) {
                continue;
            }
            if ($rdv->patient->consent('SMS') === false) {
                continue; // le patient ne veut pas de SMS
            }
            // Réservé avant l'envoi : deux exécutions ne rappellent pas deux fois.
            if (! RendezVous::whereKey($rdv->id)->whereNull('rappel_sms_le')->update(['rappel_sms_le' => now()])) {
                continue;
            }

            try {
                $sms->envoyer($rdv->patient->tel_pat, $this->message($rdv));
                $envoyes++;
            } catch (\Throwable $e) {
                RendezVous::whereKey($rdv->id)->update(['rappel_sms_le' => null]);
                Log::warning("SMS non envoyé pour le rendez-vous {$rdv->id} : " . $e::class);
                $echecs++;
            }
        }

        $this->info("Rappels envoyés : {$envoyes}. Échecs : {$echecs}.");

        return $echecs ? self::FAILURE : self::SUCCESS;
    }

    /** Ni motif ni service : un SMS peut être lu par quelqu'un d'autre. */
    private function message(RendezVous $rdv): string
    {
        $hopital = $rdv->proprietaite;

        return "{$hopital->nom_firme} : rappel de votre rendez-vous le {$rdv->date_heure->format('d/m')} à {$rdv->date_heure->format('H:i')}."
            . ($hopital->telephone ? " Info : {$hopital->telephone}" : '');
    }
}
