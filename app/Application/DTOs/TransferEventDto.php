<?php

namespace App\Application\DTOs;

use DateTimeImmutable;

final readonly class TransferEventDto
{
    public function __construct(
        public string $eventId,
        public string $stationId,
        public float $amount,
        public string $status,
        public DateTimeImmutable $createdAt,
    ) {
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self(
            eventId: (string) $payload['event_id'],
            stationId: (string) $payload['station_id'],
            amount: (float) $payload['amount'],
            status: (string) $payload['status'],
            createdAt: new DateTimeImmutable((string) $payload['created_at']),
        );
    }
}
