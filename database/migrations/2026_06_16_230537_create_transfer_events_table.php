<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Each row is one ingested transfer event from an external system.
 *
 * This IS the events table for this service — there is no separate events
 * catalog because event_id is an external natural key, not a FK to another table.
 *
 * API consumers send station_id as a station code (e.g. "S1"); it maps to
 * stations.code via the station_id FK.
 *
 * Idempotency: UNIQUE(event_id) + insertOrIgnore() inside a DB transaction.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transfer_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_id')->unique();
            $table->foreignId('station_id')->constrained('stations')->cascadeOnDelete();
            $table->decimal('amount', 15, 2);
            $table->string('status');
            $table->timestamp('created_at');
            $table->timestamp('updated_at')->nullable();

            $table->index(['station_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transfer_events');
    }
};
