<?php

namespace App\Application\DTOs;

final readonly class BatchIngestResultDto
{
    public function __construct(
        public int $inserted,
        public int $duplicates,
    ) {
    }
}
