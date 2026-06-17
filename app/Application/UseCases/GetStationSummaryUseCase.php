<?php

namespace App\Application\UseCases;

use App\Application\DTOs\StationSummaryDto;
use App\Domain\Services\TransferReconciliationService;

final class GetStationSummaryUseCase
{
    public function __construct(
        private readonly TransferReconciliationService $reconciliationService,
    ) {
    }

    public function execute(string $stationId): StationSummaryDto
    {
        return $this->reconciliationService->getStationSummary($stationId);
    }
}
