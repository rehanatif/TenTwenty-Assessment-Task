<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class OptionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray($request): array
    {
        $payload = [
            'id' => $this->id,
            'text' => $this->text,
            'created_at' => optional($this->created_at)->toISOString(),
            'updated_at' => optional($this->updated_at)->toISOString(),
        ];

        if (optional($request->user())->role === 'admin') {
            $payload['is_correct'] = $this->is_correct;
        }

        return $payload;
    }
}
