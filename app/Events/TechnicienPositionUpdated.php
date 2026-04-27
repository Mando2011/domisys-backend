<?php

namespace App\Events;

use App\Models\Technicien;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TechnicienPositionUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Technicien $technicien;

    /**
     * Create a new event instance.
     */
    public function __construct(Technicien $technicien)
    {
        $this->technicien = $technicien;
    }

    /**
     * Le canal sur lequel l'événement est diffusé.
     */
    public function broadcastOn(): Channel
    {
        // Canal public pour le dashboard admin
        return new Channel('dashboard.techniciens');
    }

    /**
     * Nom de l'événement côté front (optionnel, sinon: class name).
     */
    public function broadcastAs(): string
    {
        return 'technicien.position.updated';
    }

    /**
     * Données envoyées au front.
     */
    public function broadcastWith(): array
    {
        return [
            'id'        => $this->technicien->id,
            'nom'       => $this->technicien->nom,
            'prenom'    => $this->technicien->prenom,
            'statut'    => $this->technicien->statut,
            'latitude'  => $this->technicien->latitude,
            'longitude' => $this->technicien->longitude,
            'updated_at'=> $this->technicien->updated_at?->toISOString(),
        ];
    }
}
