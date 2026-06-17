<?php

namespace App\Infrastructure\Repositories;

use App\Application\DTOs\BatchIngestResultDto;
use App\Application\DTOs\StationSummaryDto;
use App\Application\DTOs\TransferEventDto;
use App\Domain\Repositories\TransferEventRepositoryInterface;
use App\Infrastructure\Persistence\Models\Station;
use App\Infrastructure\Persistence\Models\TransferEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Eloquent implementation of transfer event persistence.
 *
 * Concurrency & idempotency strategy:
 * - Wrap batch inserts in DB::transaction().
 * - Use insertOrIgnore() so duplicate event_id values hit the UNIQUE constraint
 *   and are skipped without overwriting existing rows.
 * - Count inserted vs duplicate rows by comparing row counts before/after insert.
 */
final class EloquentTransferEventRepository implements TransferEventRepositoryInterface
{
    public function insertBatch(array $events): BatchIngestResultDto
    {
        if ($events === []) {
            return new BatchIngestResultDto(inserted: 0, duplicates: 0);
        }

        return DB::transaction(function () use ($events): BatchIngestResultDto {
            $stationIdsByCode = $this->resolveStationIdsByCode($events);

            $rows = array_map(
                fn (TransferEventDto $event): array => [
                    'event_id' => $event->eventId,
                    'station_id' => $stationIdsByCode[$event->stationId],
                    'amount' => $event->amount,
                    'status' => $event->status,
                    'created_at' => $event->createdAt->format('Y-m-d H:i:s'),
                    'updated_at' => now(),
                ],
                $events,
            );

            $eventIds = array_column($rows, 'event_id');
            $totalRequested = count($rows);

            $existingCount = TransferEvent::query()
                ->whereIn('event_id', $eventIds)
                ->count();

            DB::table('transfer_events')->insertOrIgnore($rows);

            $storedCount = TransferEvent::query()
                ->whereIn('event_id', $eventIds)
                ->count();

            $inserted = $storedCount - $existingCount;
            $duplicates = $totalRequested - $inserted;

            Log::info('Transfer events batch ingested', [
                'requested' => $totalRequested,
                'inserted' => $inserted,
                'duplicates' => $duplicates,
            ]);

            return new BatchIngestResultDto(
                inserted: $inserted,
                duplicates: $duplicates,
            );
        });
    }

    public function getStationSummary(string $stationIdentifier): StationSummaryDto
    {
        $station = $this->resolveStation($stationIdentifier);

        if ($station === null) {
            return new StationSummaryDto(
                stationId: $stationIdentifier,
                totalApprovedAmount: 0.0,
                eventsCount: 0,
            );
        }

        $summary = TransferEvent::query()
            ->where('station_id', $station->id)
            ->selectRaw(
                'COUNT(*) AS events_count,
                SUM(CASE WHEN status = ? THEN amount ELSE 0 END) AS total_approved_amount',
                ['approved'],
            )
            ->first();

        return new StationSummaryDto(
            stationId: $station->code,
            totalApprovedAmount: (float) ($summary->total_approved_amount ?? 0),
            eventsCount: (int) ($summary->events_count ?? 0),
        );
    }

    private function resolveStation(string $stationIdentifier): ?Station
    {
        if (ctype_digit($stationIdentifier)) {
            return Station::query()->find((int) $stationIdentifier);
        }

        return Station::query()->where('code', $stationIdentifier)->first();
    }

    /**
     * @param  list<TransferEventDto>  $events
     * @return array<string, int>
     */
    private function resolveStationIdsByCode(array $events): array
    {
        $codes = array_unique(array_map(
            fn (TransferEventDto $event): string => $event->stationId,
            $events,
        ));

        return Station::query()
            ->whereIn('code', $codes)
            ->pluck('id', 'code')
            ->all();
    }
}
