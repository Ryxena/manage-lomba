<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Resources\Json\JsonResource;

class RegistrationResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'status' => strtoupper($this->status),
            'payment_proof_url' => asset('storage/' . $this->payment_proof),
            'registered_at' => $this->created_at->format('Y-m-d H:i:s'),

            'event' => new EventResource($this->whenLoaded('event')),
            'team' => new TeamResource($this->whenLoaded('team')),
        ];
    }
}
