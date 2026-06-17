# PetroApp — Station Transfer Reconciliation API

Production-quality REST API for ingesting transfer events from external systems and providing per-station reconciliation summaries. Built with **PHP 8.3**, **Laravel 12**, and **MySQL 8**.

> **API base path:** `/api/v1` (versioned). Spec paths `/transfers` and `/stations/{station_id}/summary` map to `/api/v1/transfers` and `/api/v1/stations/{station_id}/summary`.

## Quick Start

| Action | Command |
|--------|---------|
| Run locally | `make run` or `./scripts/run.sh` |
| Run tests | `make test` or `./scripts/test.sh` |
| Docker up | `docker compose up --build` |
| Docker tests | `make docker-test` or `docker compose run --rm --no-deps app sh scripts/test-docker.sh` |
| First-time setup | `make setup` |

## Tech Stack

- PHP 8.3
- Laravel 12
- MySQL 8
- Docker & Docker Compose
- Pest PHP
- Nginx

## Features

- **Fail-fast batch validation** — invalid events reject the entire batch (HTTP 400)
- **Idempotent ingestion** — duplicate `event_id` values are ignored, never overwritten
- **Concurrency-safe inserts** — `DB::transaction()` + `insertOrIgnore()` + UNIQUE index on `event_id`
- **Clean Architecture** — Domain, Application, Infrastructure, and HTTP layers
- **Station reconciliation** — approved totals and event counts per station
- **API middleware** — API key auth, JSON enforcement, request ID tracing, access logging, rate limiting

## Project Structure

```
app/
├── Application/
│   ├── DTOs/
│   └── UseCases/
├── Domain/
│   ├── Entities/
│   ├── Repositories/
│   └── Services/
├── Infrastructure/
│   ├── Persistence/Models/
│   └── Repositories/
└── Http/
    ├── Controllers/
    ├── Requests/
    └── Resources/
```

## Installation

### Prerequisites

- PHP 8.3+
- Composer 2
- MySQL 8 (or use Docker below)

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Configure MySQL in `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=petroapp
DB_USERNAME=petroapp
DB_PASSWORD=secret
```

Run migrations and seed stations:

```bash
php artisan migrate
php artisan db:seed
```

Start the development server:

```bash
php artisan serve
```

API base URL: `http://localhost:8000/api/v1`

## Docker

Start all services (app, nginx, mysql):

```bash
docker compose up --build
```

Run migrations inside the app container:

```bash
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
docker compose exec app php artisan db:seed
```

API base URL: `http://localhost:8080/api/v1`

| Service | Port |
|---------|------|
| Nginx   | 8080 |
| MySQL   | 3306 |

## Tests

Tests use SQLite in-memory (configured in `phpunit.xml`) with `RefreshDatabase`.

```bash
make test
```

or

```bash
./scripts/test.sh
php artisan test
composer test
```

**Docker:**

```bash
make docker-test
```

or

```bash
docker compose run --rm --no-deps app sh scripts/test-docker.sh
```

### API request/response examples (printed to console)

Run the demo test file to see formatted request/response output in your terminal:

```bash
php artisan test tests/Feature/TransferReconciliationApiExamplesTest.php
php artisan test --group=api-examples
```

Each test still asserts correctness — it also prints the HTTP exchange via `Tests\Support\ApiExchange`.

### Test Coverage

1. Batch insert counts (`inserted` / `duplicates`)
2. Duplicate events do not affect totals
3. Out-of-order events produce the same summary
4. Concurrent ingestion of same IDs does not double-insert
5. Station summary correctness
6. Validation failure rejects entire batch
7. Unknown status stored but excluded from totals
8. Approved totals calculated correctly
9. Multiple stations isolated
10. API response format
11. Rapid duplicate POST idempotency (HTTP layer)
12. ISO8601 offset timestamps accepted

## API Examples

### POST /api/v1/transfers

Ingest a batch of transfer events:

```bash
curl -X POST http://localhost:8080/api/v1/transfers \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -H "api-key: your-api-key-here" \
  -d '{
    "events": [
      {
        "event_id": "E1",
        "station_id": "S1",
        "amount": 100.5,
        "status": "approved",
        "created_at": "2026-02-19T10:00:00Z"
      }
    ]
  }'
```

Response:

```json
{
  "inserted": 1,
  "duplicates": 0
}
```

### GET /api/v1/stations/{station_id}/summary

Get reconciliation summary for a station:

```bash
curl http://localhost:8080/api/v1/stations/S1/summary \
  -H "Accept: application/json" \
  -H "api-key: your-api-key-here"
```

Response:

```json
{
  "station_id": "S1",
  "total_approved_amount": 450.25,
  "events_count": 12
}
```

### Validation Error (HTTP 400)

```json
{
  "message": "Validation failed",
  "errors": {
    "events.0.amount": [
      "The events.0.amount field must be at least 0."
    ]
  }
}
```

## OpenAPI

Full API specification: [`openapi.yaml`](openapi.yaml)

View with [Swagger Editor](https://editor.swagger.io/) or any OpenAPI 3 compatible tool.

## Postman

Import the collection and an environment from `postman/`:

| File | Purpose |
|------|---------|
| `postman/PetroApp.postman_collection.json` | All v1 endpoints with sample bodies |
| `postman/PetroApp.local.postman_environment.json` | `baseUrl` → `http://localhost:8000/api/v1` |
| `postman/PetroApp.docker.postman_environment.json` | `baseUrl` → `http://localhost:8080/api/v1` |

**Postman steps:**

1. **Import** → select the collection JSON
2. **Import** → select local or Docker environment
3. Activate the environment (top-right dropdown)
4. Run `php artisan migrate:fresh --seed` so stations S1–S5 exist
5. Run requests under **v1 → Transfers** and **v1 → Stations**

**Versioned endpoints:**

| Method | Path |
|--------|------|
| `POST` | `/api/v1/transfers` |
| `GET` | `/api/v1/stations/{station_id}/summary` |

## Design Decisions

### Fail-fast validation

All events in a batch are validated before any database write. If one event fails validation, the entire batch is rejected. This prevents partial ingestion of inconsistent batches from external systems.

### Summary semantics

- **`events_count`** — counts **all stored events** for the station (every status).
- **`total_approved_amount`** — sums amounts **only where `status == "approved"`**.

### Database unique constraint for idempotency

`event_id` has a UNIQUE index. Existing events are never updated or overwritten — duplicate submissions are counted and ignored.

### DB transaction + insertOrIgnore for concurrency

Batch inserts run inside `DB::transaction()`. `insertOrIgnore()` relies on the UNIQUE constraint so concurrent requests inserting the same `event_id` cannot create duplicate rows. Inserted vs duplicate counts are derived by comparing row counts before and after insert within the transaction.

See `EloquentTransferEventRepository` for implementation details.

### Repository pattern

`TransferEventRepositoryInterface` defines persistence contracts in the Domain layer. `EloquentTransferEventRepository` implements MySQL/Eloquent specifics in Infrastructure. This keeps business logic independent of the ORM.

### Relational schema

- **`stations`** — master data (`code`, `name`); seeded via `StationSeeder`
- **`transfer_events`** — FK `station_id` → `stations.id`; API still accepts `station_id` as the station **code** (e.g. `S1`)

Seed stations before ingesting events: `php artisan db:seed`

### API middleware

| Middleware | Purpose |
|------------|---------|
| `CheckApiKey` | Validates `api-key` header against `API_KEY` in `.env` |
| `AssignRequestId` | Sets/propagates `X-Request-Id` for tracing |
| `ForceJsonRequest` | Forces `Accept: application/json`; requires JSON `Content-Type` on writes |
| `LogApiRequests` | Logs method, path, status, duration (info level) |
| `throttle:api` | Rate limits API routes (Laravel default: 60/min) |

Set in `.env`:

```env
API_KEY=your-secret-key-here
```

Default dev key is set in `config/api.php` if `API_KEY` is not defined.

### Service layer + use cases

- **Use cases** (`IngestTransferEventsUseCase`, `GetStationSummaryUseCase`) — application entry points
- **Domain service** (`TransferReconciliationService`) — orchestrates repository calls
- **Controllers** — thin HTTP adapters only

### Tradeoffs

| Decision | Benefit | Tradeoff |
|----------|---------|----------|
| `insertOrIgnore` vs upsert | Guarantees immutability of stored events | Cannot update event status if it changes upstream |
| Fail-fast batch validation | Consistent batch semantics | Entire batch rejected for one bad row |
| Count before/after insert | Accurate duplicate reporting | Extra SELECT queries per batch |
| Single `created_at` column | Matches external event timestamp | No separate "ingested at" audit column |

## License

MIT
