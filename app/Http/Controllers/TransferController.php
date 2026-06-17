<?php

namespace App\Http\Controllers;

use App\Application\UseCases\IngestTransferEventsUseCase;
use App\Http\Requests\StoreTransferEventsRequest;
use App\Http\Resources\BatchIngestResultResource;
use Illuminate\Http\JsonResponse;

class TransferController extends Controller
{
    public function __construct(
        private readonly IngestTransferEventsUseCase $ingestTransferEventsUseCase,
    ) {
    }

    public function store(StoreTransferEventsRequest $request): JsonResponse
    {
        $result = $this->ingestTransferEventsUseCase->execute(
            $request->validated('events'),
        );

        return (new BatchIngestResultResource($result))
            ->response()
            ->setStatusCode(200);
    }
}
