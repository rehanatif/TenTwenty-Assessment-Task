<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class SubmissionHistoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray($request): array
    {
        return [
            'submissions' => SubmissionResource::collection($this->resource['submissions'])->toArray($request),
            'in_progress' => SubmissionResource::collection($this->resource['in_progress'])->toArray($request),
            'prizes' => PrizeResource::collection($this->resource['prizes'])->toArray($request),
        ];
    }
}
