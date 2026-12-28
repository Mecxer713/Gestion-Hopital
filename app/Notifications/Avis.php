<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */


namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Envoi;

/** Message affiché dans la cloche de l'application. Pas de détail médical : il s'affiche à l'écran de tous. */
class Avis extends Notification
{
    public function __construct(private string $titre, private string $texte, private ?string $url = null, private bool $urgent = false) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['titre' => $this->titre, 'texte' => $this->texte, 'url' => $this->url, 'urgent' => $this->urgent];
    }

    /** @param  iterable<User|null>|User|null  $personnes */
    public static function envoyer(iterable|User|null $personnes, string $titre, string $texte, ?string $url = null, bool $urgent = false): void
    {
        $personnes = collect($personnes instanceof User ? [$personnes] : $personnes)->filter()->unique('id');
        if ($personnes->isNotEmpty()) {
            Envoi::send($personnes, new self($titre, $texte, $url, $urgent));
        }
    }
}
