<?php

use App\Application\DTOs\TransferEventDto;
use App\Domain\Repositories\TransferEventRepositoryInterface;
use App\Infrastructure\Repositories\EloquentTransferEventRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\StationSeeder::class);
});

function validTransferEvent(array $overrides = []): array
{
    return array_merge([
        'event_id' => 'E1',
        'station_id' => 'S1',
        'amount' => 100.5,
        'status' => 'approved',
        'created_at' => '2026-02-19T10:00:00Z',
    ], $overrides);
}

describe('POST /api/v1/transfers', function () {
    it('returns inserted and duplicate counts for batch insert', function () {
        $response = $this->postJson('/api/v1/transfers', [
            'events' => [
                validTransferEvent(['event_id' => 'E1']),
                validTransferEvent(['event_id' => 'E2']),
                validTransferEvent(['event_id' => 'E3']),
            ],
        ]);

        $response->assertOk()
            ->assertJson([
                'inserted' => 3,
                'duplicates' => 0,
            ]);
    });

    it('counts duplicates when resubmitting existing events', function () {
        $this->postJson('/api/v1/transfers', [
            'events' => [validTransferEvent(['event_id' => 'E1'])],
        ])->assertOk();

        $response = $this->postJson('/api/v1/transfers', [
            'events' => [
                validTransferEvent(['event_id' => 'E1']),
                validTransferEvent(['event_id' => 'E2']),
            ],
        ]);

        $response->assertOk()
            ->assertJson([
                'inserted' => 1,
                'duplicates' => 1,
            ]);
    });

    it('does not change totals when duplicate events are submitted', function () {
        $this->postJson('/api/v1/transfers', [
            'events' => [validTransferEvent(['event_id' => 'E1', 'amount' => 200])],
        ]);

        $this->postJson('/api/v1/transfers', [
            'events' => [validTransferEvent(['event_id' => 'E1', 'amount' => 999])],
        ]);

        $this->getJson('/api/v1/stations/S1/summary')
            ->assertOk()
            ->assertJson([
                'station_id' => 'S1',
                'total_approved_amount' => 200,
                'events_count' => 1,
            ]);
    });

    it('produces the same summary regardless of event arrival order', function () {
        $this->postJson('/api/v1/transfers', [
            'events' => [
                validTransferEvent(['event_id' => 'E3', 'amount' => 50, 'created_at' => '2026-02-19T12:00:00Z']),
                validTransferEvent(['event_id' => 'E1', 'amount' => 100, 'created_at' => '2026-02-19T10:00:00Z']),
                validTransferEvent(['event_id' => 'E2', 'amount' => 25, 'status' => 'pending', 'created_at' => '2026-02-19T11:00:00Z']),
            ],
        ]);

        $this->getJson('/api/v1/stations/S1/summary')
            ->assertOk()
            ->assertJson([
                'station_id' => 'S1',
                'total_approved_amount' => 150,
                'events_count' => 3,
            ]);
    });

    it('does not double insert when concurrent requests ingest the same ids', function () {
        $repository = app(TransferEventRepositoryInterface::class);
        $events = [
            TransferEventDto::fromArray(validTransferEvent(['event_id' => 'E-CONCURRENT'])),
        ];

        DB::transaction(fn () => $repository->insertBatch($events));
        DB::transaction(fn () => $repository->insertBatch($events));

        $this->assertDatabaseCount('transfer_events', 1);

        $this->getJson('/api/v1/stations/S1/summary')
            ->assertOk()
            ->assertJson([
                'events_count' => 1,
                'total_approved_amount' => 100.5,
            ]);
    });

    it('multiple rapid POST requests with the same event_id only store one row', function () {
        foreach (range(1, 5) as $attempt) {
            $this->postJson('/api/v1/transfers', [
                'events' => [validTransferEvent(['event_id' => 'E-RAPID'])],
            ])->assertOk();
        }

        expect(DB::table('transfer_events')->where('event_id', 'E-RAPID')->count())->toBe(1);
    });

    it('accepts ISO8601 created_at with numeric timezone offset', function () {
        $this->postJson('/api/v1/transfers', [
            'events' => [
                validTransferEvent([
                    'event_id' => 'E-ISO8601',
                    'created_at' => '2026-02-19T10:00:00+00:00',
                ]),
            ],
        ])->assertOk()->assertJson(['inserted' => 1, 'duplicates' => 0]);
    });

    it('rejects the entire batch when any event is invalid', function () {
        $response = $this->postJson('/api/v1/transfers', [
            'events' => [
                validTransferEvent(['event_id' => 'E1']),
                validTransferEvent(['event_id' => 'E2', 'amount' => -1]),
            ],
        ]);

        $response->assertStatus(400)
            ->assertJsonStructure([
                'message',
                'errors',
            ])
            ->assertJson([
                'message' => 'Validation failed',
            ]);

        $this->assertDatabaseCount('transfer_events', 0);
    });

    it('rejects events referencing unknown station codes', function () {
        $response = $this->postJson('/api/v1/transfers', [
            'events' => [
                validTransferEvent(['event_id' => 'E1', 'station_id' => 'UNKNOWN']),
            ],
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'message' => 'Validation failed',
            ]);

        $this->assertDatabaseCount('transfer_events', 0);
    });

    it('stores unknown statuses but excludes them from approved totals', function () {
        $this->postJson('/api/v1/transfers', [
            'events' => [
                validTransferEvent(['event_id' => 'E1', 'amount' => 100, 'status' => 'approved']),
                validTransferEvent(['event_id' => 'E2', 'amount' => 50, 'status' => 'unknown_status']),
            ],
        ])->assertOk();

        $this->getJson('/api/v1/stations/S1/summary')
            ->assertOk()
            ->assertJson([
                'total_approved_amount' => 100,
                'events_count' => 2,
            ]);
    });

    it('calculates approved totals correctly', function () {
        $this->postJson('/api/v1/transfers', [
            'events' => [
                validTransferEvent(['event_id' => 'E1', 'amount' => 100.25, 'status' => 'approved']),
                validTransferEvent(['event_id' => 'E2', 'amount' => 50.00, 'status' => 'approved']),
                validTransferEvent(['event_id' => 'E3', 'amount' => 75.00, 'status' => 'rejected']),
            ],
        ]);

        $this->getJson('/api/v1/stations/S1/summary')
            ->assertOk()
            ->assertJson([
                'total_approved_amount' => 150.25,
                'events_count' => 3,
            ]);
    });

    it('isolates summaries per station', function () {
        $this->postJson('/api/v1/transfers', [
            'events' => [
                validTransferEvent(['event_id' => 'E1', 'station_id' => 'S1', 'amount' => 100]),
                validTransferEvent(['event_id' => 'E2', 'station_id' => 'S2', 'amount' => 200]),
            ],
        ]);

        $this->getJson('/api/v1/stations/S1/summary')
            ->assertOk()
            ->assertJson([
                'station_id' => 'S1',
                'total_approved_amount' => 100,
                'events_count' => 1,
            ]);

        $this->getJson('/api/v1/stations/S2/summary')
            ->assertOk()
            ->assertJson([
                'station_id' => 'S2',
                'total_approved_amount' => 200,
                'events_count' => 1,
            ]);
    });

    it('returns the expected ingest response format', function () {
        $response = $this->postJson('/api/v1/transfers', [
            'events' => [validTransferEvent()],
        ]);

        $response->assertOk()
            ->assertExactJson([
                'inserted' => 1,
                'duplicates' => 0,
            ]);
    });
});

describe('GET /api/v1/stations/{station_id}/summary', function () {
    it('returns station summary with correct format', function () {
        $this->postJson('/api/v1/transfers', [
            'events' => [validTransferEvent(['event_id' => 'E1', 'amount' => 450.25])],
        ]);

        $this->postJson('/api/v1/transfers', [
            'events' => array_map(
                fn (int $index) => validTransferEvent([
                    'event_id' => 'E'.($index + 2),
                    'amount' => 10,
                    'status' => $index % 2 === 0 ? 'approved' : 'pending',
                ]),
                range(1, 11),
            ),
        ]);

        $response = $this->getJson('/api/v1/stations/S1/summary');

        $response->assertOk()
            ->assertJsonStructure([
                'station_id',
                'total_approved_amount',
                'events_count',
            ])
            ->assertJson([
                'station_id' => 'S1',
                'events_count' => 12,
            ]);

        expect($response->json('total_approved_amount'))->toBeGreaterThan(450);
    });

    it('returns zero summary for unknown stations', function () {
        $this->getJson('/api/v1/stations/UNKNOWN/summary')
            ->assertOk()
            ->assertExactJson([
                'station_id' => 'UNKNOWN',
                'total_approved_amount' => 0,
                'events_count' => 0,
            ]);
    });

    it('accepts numeric database id in the URL and returns the same summary as station code', function () {
        $this->postJson('/api/v1/transfers', [
            'events' => [validTransferEvent(['event_id' => 'E-BY-ID', 'amount' => 75])],
        ]);

        $station = \App\Infrastructure\Persistence\Models\Station::query()
            ->where('code', 'S1')
            ->firstOrFail();

        $this->getJson("/api/v1/stations/{$station->id}/summary")
            ->assertOk()
            ->assertJson([
                'station_id' => 'S1',
                'total_approved_amount' => 75,
                'events_count' => 1,
            ]);
    });
});

describe('EloquentTransferEventRepository', function () {
    it('inserts batch via repository with correct counts', function () {
        $repository = new EloquentTransferEventRepository();

        $result = $repository->insertBatch([
            TransferEventDto::fromArray(validTransferEvent(['event_id' => 'R1'])),
            TransferEventDto::fromArray(validTransferEvent(['event_id' => 'R2'])),
        ]);

        expect($result->inserted)->toBe(2)
            ->and($result->duplicates)->toBe(0);

        $duplicateResult = $repository->insertBatch([
            TransferEventDto::fromArray(validTransferEvent(['event_id' => 'R1'])),
            TransferEventDto::fromArray(validTransferEvent(['event_id' => 'R3'])),
        ]);

        expect($duplicateResult->inserted)->toBe(1)
            ->and($duplicateResult->duplicates)->toBe(1);
    });
});
