<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class LeaderboardEntryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray($request): array
    {
        $firstSubmit = $this->first_submit
            ? \Illuminate\Support\Carbon::parse($this->first_submit)->toISOString()
            : null;

        return [
            'user_id' => $this->user_id,
            'score' => (int) $this->score,
            'first_submit' => $firstSubmit,
        ];
    }
}
