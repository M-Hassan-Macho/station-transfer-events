<?php

/**
 * Demonstration tests that print request/response payloads to the terminal.
 *
 * Run (shows output in console):
 *   php artisan test tests/Feature/TransferReconciliationApiExamplesTest.php
 *   php artisan test --group=api-examples
 */

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\ApiExchange;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\StationSeeder::class);
});

function exampleEvent(array $overrides = []): array
{
    return array_merge([
        'event_id' => 'E-DEMO-1',
        'station_id' => 'S1',
        'amount' => 100.5,
        'status' => 'approved',
        'created_at' => '2026-02-19T10:00:00Z',
    ], $overrides);
}

describe('API examples (request/response output)', function () {
    it('displays POST /api/v1/transfers — batch ingest', function () {
        $payload = [
            'events' => [
                exampleEvent(['event_id' => 'E-DEMO-1']),
                exampleEvent(['event_id' => 'E-DEMO-2', 'amount' => 50, 'status' => 'pending']),
            ],
        ];

        $response = $this->postJson('/api/v1/transfers', $payload);

        ApiExchange::dump(
            title: 'Ingest transfer events',
            method: 'POST',
            uri: '/api/v1/transfers',
            requestBody: $payload,
            response: $response,
        );

        $response->assertOk()->assertJson(['inserted' => 2, 'duplicates' => 0]);
    })->group('api-examples');

    it('displays POST /api/v1/transfers — duplicate resubmit', function () {
        $this->postJson('/api/v1/transfers', [
            'events' => [exampleEvent(['event_id' => 'E-DEMO-DUP'])],
        ]);

        $payload = [
            'events' => [exampleEvent(['event_id' => 'E-DEMO-DUP', 'amount' => 999])],
        ];

        $response = $this->postJson('/api/v1/transfers', $payload);

        ApiExchange::dump(
            title: 'Resubmit duplicate event_id (original row preserved)',
            method: 'POST',
            uri: '/api/v1/transfers',
            requestBody: $payload,
            response: $response,
        );

        $response->assertOk()->assertJson(['inserted' => 0, 'duplicates' => 1]);
    })->group('api-examples');

    it('displays POST /api/v1/transfers — validation error', function () {
        $payload = [
            'events' => [
                exampleEvent(['event_id' => 'E-DEMO-BAD', 'amount' => -1]),
            ],
        ];

        $response = $this->postJson('/api/v1/transfers', $payload);

        ApiExchange::dump(
            title: 'Validation failure (fail-fast, HTTP 400)',
            method: 'POST',
            uri: '/api/v1/transfers',
            requestBody: $payload,
            response: $response,
        );

        $response->assertStatus(400)->assertJson(['message' => 'Validation failed']);
    })->group('api-examples');

    it('displays GET /api/v1/stations/{station_id}/summary', function () {
        $this->postJson('/api/v1/transfers', [
            'events' => [
                exampleEvent(['event_id' => 'E-DEMO-S1-A', 'amount' => 100, 'status' => 'approved']),
                exampleEvent(['event_id' => 'E-DEMO-S1-B', 'amount' => 50, 'status' => 'pending']),
            ],
        ]);

        $uri = '/api/v1/stations/S1/summary';
        $response = $this->getJson($uri);

        ApiExchange::dump(
            title: 'Station reconciliation summary',
            method: 'GET',
            uri: $uri,
            requestBody: null,
            response: $response,
        );

        $response->assertOk()->assertJson([
            'station_id' => 'S1',
            'total_approved_amount' => 100,
            'events_count' => 2,
        ]);
    })->group('api-examples');
});
