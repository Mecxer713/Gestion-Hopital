<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Prévient l'équipe technique par e-mail quand le logiciel rencontre une erreur.
 * Le message de l'exception n'est pas envoyé : il peut contenir des données de patients.
 */
class AlerteErreur
{
    public static function envoyer(Throwable $e): void
    {
        $destinataire = config('alertes.email');
        if (! $destinataire) {
            return;
        }

        try {
            $lieu = str_replace(base_path() . '/', '', $e->getFile()) . ':' . $e->getLine();

            // La même erreur n'est signalée qu'une fois par heure.
            if (! Cache::add('alerte-erreur:' . md5($e::class . $lieu), true, now()->addHour())) {
                return;
            }

            $console = app()->runningInConsole();
            $texte = implode("\n", [
                'Une erreur est survenue dans ' . config('app.name') . '.',
                '',
                'Erreur : ' . $e::class,
                "Fichier : {$lieu}",
                'Origine : ' . ($console ? 'tâche automatique ou console' : request()->method() . ' ' . (request()->route()?->uri() ?? 'page inconnue')),
                'Compte : ' . ($console ? '' : (auth()->id() ?? 'non connecté')),
                'Date : ' . now()->format('d/m/Y H:i:s'),
                '',
                'Le détail est dans storage/logs sur le serveur. La même erreur ne sera pas signalée de nouveau avant une heure.',
            ]);

            Mail::raw($texte, fn ($m) => $m->to($destinataire)->subject('[' . config('app.name') . '] Erreur : ' . class_basename($e)));
        } catch (Throwable $echec) {
            // Une alerte impossible à envoyer ne doit jamais cacher l'erreur d'origine.
            Log::warning('Alerte par e-mail impossible : ' . $echec::class);
        }
    }
}
