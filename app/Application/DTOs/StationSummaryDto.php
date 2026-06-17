<?php

namespace App\Application\DTOs;

final readonly class StationSummaryDto
{
    public function __construct(
        public string $stationId,
        public float $totalApprovedAmount,
        public int $eventsCount,
    ) {
    }
}
