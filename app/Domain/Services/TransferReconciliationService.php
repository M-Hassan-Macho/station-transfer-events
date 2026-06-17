<?php

namespace App\Domain\Services;

use App\Application\DTOs\BatchIngestResultDto;
use App\Application\DTOs\StationSummaryDto;
use App\Application\DTOs\TransferEventDto;
use App\Domain\Repositories\TransferEventRepositoryInterface;
use Illuminate\Support\Facades\Log;

/**
 * Domain service orchestrating transfer event ingestion and reconciliation.
 */
final class TransferReconciliationService
{
    public function __construct(
        private readonly TransferEventRepositoryInterface $transferEventRepository,
    ) {
    }

    /**
     * @param  list<TransferEventDto>  $events
     */
    public function ingestEvents(array $events): BatchIngestResultDto
    {
        Log::debug('Ingesting transfer events batch', [
            'count' => count($events),
        ]);

        return $this->transferEventRepository->insertBatch($events);
    }

    public function getStationSummary(string $stationId): StationSummaryDto
    {
        Log::debug('Fetching station reconciliation summary', [
            'station_id' => $stationId,
        ]);

        return $this->transferEventRepository->getStationSummary($stationId);
    }
}
