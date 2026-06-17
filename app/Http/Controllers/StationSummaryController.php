<?php

namespace App\Http\Controllers;

use App\Application\UseCases\GetStationSummaryUseCase;
use App\Http\Resources\StationSummaryResource;
use Illuminate\Http\JsonResponse;

class StationSummaryController extends Controller
{
    public function __construct(
        private readonly GetStationSummaryUseCase $getStationSummaryUseCase,
    ) {
    }

    public function show(string $station_id): JsonResponse
    {
        $summary = $this->getStationSummaryUseCase->execute($station_id);

        return (new StationSummaryResource($summary))
            ->response()
            ->setStatusCode(200);
    }
}
