<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Resources\Json\JsonResource;

class TeamResource extends JsonResource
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
            'team_name' => $this->team_name,
            'is_solo' => (bool)$this->is_solo,
            // Hanya tampilkan leader dan members JIKA controller melakukan Eager Loading (with)
            'leader' => new UserResource($this->whenLoaded('leader')),
            'members' => UserResource::collection($this->whenLoaded('members')),
        ];
    }
}
