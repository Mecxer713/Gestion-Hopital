<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Agenda\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Modules\Agenda\Mail\AppointmentReminder;
use Modules\Agenda\Models\RendezVous;

class SendAppointmentReminderEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(protected RendezVous $rendezvous) {}

    public function handle(): void
    {
        // Sans adresse, on n'envoie rien : jamais de destinataire fictif.
        if ($email = $this->rendezvous->patient?->email) {
            Mail::to($email)->send(new AppointmentReminder($this->rendezvous));
        }
    }
}
