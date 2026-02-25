<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Resources\Json\JsonResource;

class EventResource extends JsonResource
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
            'title' => $this->title,
            'description' => $this->description,
            'max_teams' => (int)$this->max_teams,
            'price' => (float)$this->price,
            'registration_start' => $this->registration_start->format('d-m-Y H:i:s'),
            'registration_deadline' => $this->registration_deadline->format('d-m-Y H:i:s'),
            'event_date' => $this->event_date->format('d-m-Y'),
            'is_open' => now()->between($this->registration_start, $this->registration_deadline),
            'registered_teams_count' => $this->whenCounted('registrations'),
        ];
    }
}
