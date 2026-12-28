<?php

/**
 * Gestion Hôpital (MedicarePro)
 *
 * @author    Mecxer Inc.
 * @copyright 2026 Mecxer Inc.
 */

namespace Modules\Agenda\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\Agenda\Models\RendezVous;

class PatientArrived implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $rendezvous;

    /**
     * Create a new event instance.
     */
    public function __construct(RendezVous $rendezvous)
    {
        $this->rendezvous = $rendezvous;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        // Canaux privés : l'accès est contrôlé dans routes/channels.php.
        return [
            new PrivateChannel('reception.' . $this->rendezvous->proprietaite_id),
            new PrivateChannel('medecin.' . $this->rendezvous->medecin_id),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'patient.arrived';
    }

    /**
     * Données diffusées : le strict nécessaire, pas le dossier complet.
     */
    public function broadcastWith(): array
    {
        return [
            'id'      => $this->rendezvous->id,
            'patient' => $this->rendezvous->patient?->nom_pat,
            'salle'   => $this->rendezvous->salle,
        ];
    }
}
