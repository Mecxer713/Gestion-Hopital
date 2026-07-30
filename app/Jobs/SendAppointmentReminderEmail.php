<?php

namespace App\Jobs;

use App\Models\RendezVous;
use App\Mail\AppointmentReminder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class SendAppointmentReminderEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected RendezVous $rendezvous;

    /**
     * Create a new job instance.
     */
    public function __construct(RendezVous $rendezvous)
    {
        $this->rendezvous = $rendezvous;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        // Supposons qu'il y a un email associé au patient, ou on log simplement si l'email n'est pas rempli
        // Pour l'exemple, on envoie à l'email du patient s'il existe, sinon on log.
        $email = $this->rendezvous->patient->email ?? 'patient@example.com';
        
        try {
            Mail::to($email)->send(new AppointmentReminder($this->rendezvous));
            Log::info("Rappel envoyé pour le rendez-vous {$this->rendezvous->id} à {$email}");
        } catch (\Exception $e) {
            Log::error("Erreur lors de l'envoi du rappel pour le rendez-vous {$this->rendezvous->id} : " . $e->getMessage());
        }
    }
}
