<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class SubmissionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'contest_id' => $this->contest_id,
            'user_id' => $this->user_id,
            'status' => $this->status,
            'total_score' => $this->total_score,
            'started_at' => optional($this->started_at)->toISOString(),
            'submitted_at' => optional($this->submitted_at)->toISOString(),
            'contest' => new ContestResource($this->whenLoaded('contest')),
            'prize' => new PrizeResource($this->whenLoaded('prize')),
            'answers' => AnswerResource::collection($this->whenLoaded('answers')),
            'created_at' => optional($this->created_at)->toISOString(),
            'updated_at' => optional($this->updated_at)->toISOString(),
        ];
    }
}
