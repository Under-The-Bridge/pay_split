<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\MemberResource;

class GroupResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'color' => $this->color,
            'owner' => new MemberResource($this->whenLoaded("owner")),
            'members' => MemberResource::collection($this->whenLoaded("members")),
            'member_count' => MemberResource::collection($this->whenLoaded("members"))->count(),
            'created_at' => $this->created_at
        ];
    }
}
