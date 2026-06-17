<?php

namespace App\Http\Resources;

use App\Application\DTOs\BatchIngestResultDto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin BatchIngestResultDto */
class BatchIngestResultResource extends JsonResource
{
    /**
     * @return array<string, int>
     */
    public function toArray(Request $request): array
    {
        return [
            'inserted' => $this->resource->inserted,
            'duplicates' => $this->resource->duplicates,
        ];
    }
}
