<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Impression\Services;

use Illuminate\Validation\ValidationException;
use Modules\Impression\Models\Imprimante;

/** Envoi direct à une imprimante du réseau local, port brut 9100 à 9109. */
class Reseau
{
    public function envoyer(Imprimante $imprimante, string $contenu): void
    {
        if (! $imprimante->directe() || ! self::locale($imprimante->adresse)) {
            $this->refuser('Cette imprimante ne reçoit pas d\'envoi direct.');
        }
        $flux = @stream_socket_client("tcp://{$imprimante->adresse}:{$imprimante->port}", $code, $erreur, 4);
        if (! $flux) {
            $this->refuser("L'imprimante {$imprimante->nom} ne répond pas. Vérifiez qu'elle est allumée et reliée au réseau.");
        }
        stream_set_timeout($flux, 10);
        for ($envoye = 0; $envoye < strlen($contenu); $envoye += $n) {
            if (! $n = @fwrite($flux, substr($contenu, $envoye, 65536))) {
                fclose($flux);
                $this->refuser("L'envoi à {$imprimante->nom} s'est interrompu.");
            }
        }
        fclose($flux);
    }

    /** Une adresse privée seulement : le serveur ne contacte jamais Internet ni lui-même par ce chemin. */
    public static function locale(?string $adresse): bool
    {
        return filter_var($adresse, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false
            && (bool) preg_match('/^(10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.)/', $adresse);
    }

    private function refuser(string $message): never
    {
        throw ValidationException::withMessages(['imprimante' => $message]);
    }
}
