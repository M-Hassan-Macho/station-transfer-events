<?php

namespace App\Application\UseCases;

use App\Application\DTOs\BatchIngestResultDto;
use App\Application\DTOs\TransferEventDto;
use App\Domain\Services\TransferReconciliationService;

final class IngestTransferEventsUseCase
{
    public function __construct(
        private readonly TransferReconciliationService $reconciliationService,
    ) {
    }

    /**
     * @param  list<array<string, mixed>>  $rawEvents
     */
    public function execute(array $rawEvents): BatchIngestResultDto
    {
        $events = array_map(
            fn (array $payload): TransferEventDto => TransferEventDto::fromArray($payload),
            $rawEvents,
        );

        return $this->reconciliationService->ingestEvents($events);
    }
}
