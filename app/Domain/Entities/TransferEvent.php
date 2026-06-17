<?php

namespace App\Domain\Entities;

use DateTimeImmutable;

/**
 * Domain entity representing a transfer event from an external system.
 */
final readonly class TransferEvent
{
    public function __construct(
        public string $eventId,
        public string $stationId,
        public float $amount,
        public string $status,
        public DateTimeImmutable $createdAt,
    ) {
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }
}
