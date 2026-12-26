<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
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
            'name' => $this->name,
            'nim' => $this->nim,
            'email' => $this->email,
            'role' => $this->role,
            'profile_photo_url' => $this->profile_photo_path === null
                ? null
                : route('api.v1.profile.photo'),
            'created_at' => $this->created_at,
        ];
    }
}
