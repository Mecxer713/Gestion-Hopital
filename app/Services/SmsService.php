<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class SmsService
{
    public function actif(): bool
    {
        return in_array(config('sms.driver'), ['log', 'http'], true);
    }

    /** Lève une exception si l'envoi échoue, pour que l'appelant puisse réessayer. */
    public function envoyer(string $telephone, string $message): void
    {
        $numero = $this->normaliser($telephone) ?? throw new RuntimeException('Numéro de téléphone inutilisable.');
        $message = Str::ascii($message); // les accents doublent le prix d'un SMS

        if (config('sms.driver') === 'log') {
            Log::info('SMS (essai)', ['destinataire' => $numero, 'message' => $message]);

            return;
        }

        $champs = config('sms.champs');
        Http::withToken((string) config('sms.jeton'))->acceptJson()->timeout(15)
            ->post((string) config('sms.url'), array_filter([
                $champs['destinataire'] => $numero,
                $champs['message'] => $message,
                $champs['expediteur'] => config('sms.expediteur'),
            ]))->throw();
    }

    /** Format international, ou null si le numéro n'est pas exploitable. */
    public function normaliser(string $telephone): ?string
    {
        // Plusieurs numéros peuvent être saisis : on garde le premier.
        $premier = preg_split('/[\/,;]/', $telephone)[0];
        $chiffres = preg_replace('/\D/', '', $premier);
        $international = str_starts_with(trim($premier), '+') || str_starts_with($chiffres, '00');
        $indicatif = config('sms.indicatif');

        $numero = match (true) {
            $international => ltrim($chiffres, '0'),
            str_starts_with($chiffres, $indicatif) => $chiffres,
            default => $indicatif . ltrim($chiffres, '0'),
        };

        return strlen($numero) >= 10 && strlen($numero) <= 15 ? "+{$numero}" : null;
    }
}
