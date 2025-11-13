<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PrizeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'contest_id' => $this->contest_id,
            'submission_id' => $this->submission_id,
            'user_id' => $this->user_id,
            'prize' => $this->prize,
            'awarded_at' => optional($this->awarded_at)->toISOString(),
            'created_at' => optional($this->created_at)->toISOString(),
            'updated_at' => optional($this->updated_at)->toISOString(),
            'contest' => new ContestResource($this->whenLoaded('contest')),
        ];
    }
}
