<?php

namespace App\Http\Resources;

use App\Application\DTOs\StationSummaryDto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin StationSummaryDto */
class StationSummaryResource extends JsonResource
{
    /**
     * @return array<string, float|int|string>
     */
    public function toArray(Request $request): array
    {
        return [
            'station_id' => $this->resource->stationId,
            'total_approved_amount' => round($this->resource->totalApprovedAmount, 2),
            'events_count' => $this->resource->eventsCount,
        ];
    }
}
