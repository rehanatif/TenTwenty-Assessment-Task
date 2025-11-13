<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class SubmissionStartResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray($request): array
    {
        return [
            'submission_id' => $this->id,
            'status' => $this->status,
            'started_at' => optional($this->started_at)->toISOString(),
            'contest_id' => $this->contest_id,
        ];
    }
}
