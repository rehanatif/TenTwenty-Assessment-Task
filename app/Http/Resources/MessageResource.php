<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class MessageResource extends JsonResource
{
    /**
     * Create a new resource instance.
     */
    public static function makeMessage(string $message, array $extra = []): self
    {
        return self::make(array_merge(['message' => $message], $extra));
    }

    /**
     * Transform the resource into an array.
     */
    public function toArray($request): array
    {
        return $this->resource;
    }
}
