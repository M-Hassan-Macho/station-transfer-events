<?php

namespace App\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Eloquent persistence model for transfer events.
 *
 * The created_at column stores the external event timestamp (not the row insert time).
 * station_id is a FK to stations.id; the external code lives on stations.code.
 */
class TransferEvent extends Model
{
    public const CREATED_AT = null;

    public const UPDATED_AT = 'updated_at';

    protected $fillable = [
        'event_id',
        'station_id',
        'amount',
        'status',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'station_id' => 'integer',
            'amount' => 'decimal:2',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }
}
