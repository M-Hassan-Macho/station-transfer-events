<?php

namespace App\Domain\Repositories;

use App\Application\DTOs\BatchIngestResultDto;
use App\Application\DTOs\StationSummaryDto;
use App\Application\DTOs\TransferEventDto;

interface TransferEventRepositoryInterface
{
    /**
     * Insert events idempotently using insertOrIgnore within a transaction.
     *
     * @param  list<TransferEventDto>  $events
     */
    public function insertBatch(array $events): BatchIngestResultDto;

    public function getStationSummary(string $stationId): StationSummaryDto;
}
