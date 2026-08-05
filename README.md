# Notification Service

[![CI](https://github.com/alex-frolov/notification-service/actions/workflows/ci.yml/badge.svg)](https://github.com/alex-frolov/notification-service/actions/workflows/ci.yml)
[![PHP](https://img.shields.io/badge/PHP-8.5-8892BF)](https://www.php.net)
[![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20)](https://laravel.com)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](LICENSE)

Asynchronous notification microservice: batch delivery of SMS and email messages with priority queues, Redis-based deduplication, dead-letter handling, and full status audit trail.

Built as a reference for a common production pattern: **HTTP API → message broker → worker → provider adapters**, with at-least-once semantics and exactly-once behavior at the business-logic level.

## Stack

| Layer | Technology |
|---|---|
| Language | PHP 8.5 |
| Framework | Laravel 13 |
| Database | PostgreSQL 13+ |
| Broker | RabbitMQ 3+ (`x-max-priority=10`, DLX) |
| Cache / dedup | Redis 6+ |
| Web server | Nginx + PHP-FPM (Supervisor) |
| Infra | Docker / Docker Compose |

## Architecture

```
Client ── POST /api/v1/notifications/batch ──▶ API (Laravel 13)
        │
        ├─ Validation (recipients, channel, message)
        ├─ Rate limit (throttle middleware)
        ├─ Persist Notification (status: in_queue)
        └─ Publish to RabbitMQ ──▶ notifications queue (x-max-priority=10)
                                          │
                                          ▼
                              Queue worker (queue:work)
                                          │
                       ┌──────────────────┼───────────────────┐
                       ▼                  ▼                   ▼
              Deduplication         Provider factory      Status service
              (Redis: dedup:hash)   (Strategy: SMS/       (Notification +
                                    Email adapters)       status log)
                                                               │
                                                               ▼
                                                    NotificationStatusLog
                                                           (PostgreSQL)
```

Message lifecycle: `in_queue → sended → delivered | fail`. Every transition is recorded in `notification_status_log` — a full audit trail per notification.

### Key design decisions

- **Async processing via RabbitMQ** — the API never blocks on provider calls; it enqueues and returns `202 Accepted` with a job ID.
- **Priority queues** (`x-max-priority=10`) — transactional messages (OTP, urgent) jump ahead of bulk marketing.
- **Deduplication (Redis)** — identical payloads are skipped; the original delivery result is reused (idempotent batch retries).
- **Dead Letter Queue** — after `--tries` is exhausted, messages land in `notifications.failed` via DLX for manual inspection.
- **Provider adapters (Strategy pattern)** — `MessageProviderFactory` selects SMS/Email implementations; mocks included for local testing, real gateways plug in behind the same interface.
- **Status audit trail** — every state change is persisted, enabling reconciliation and business reporting.
- **Rate limiting** — per-IP throttle on the API, tuned via `NOTIFICATION_RATE_LIMIT_MAX` / `NOTIFICATION_RATE_LIMIT_DECAY`.

## API

All endpoints are mounted under `/api`. OpenAPI (Swagger) spec is generated with `swagger-php` and available at `GET /swagger.json` (Swagger UI: `/api-docs`).

| Method | Path | Description |
|---|---|---|
| `POST` | `/api/v1/notifications/batch` | Enqueue a batch of notifications (202 Accepted) |
| `GET` | `/api/v1/notifications/{subscriber_id}` | Notification history for a subscriber |
| `GET` | `/api/v1/jobs/{job_id}` | Status of an enqueued job |
| `GET` | `/up` | Health check (Laravel) |

### Example

```bash
curl -X POST http://localhost/api/v1/notifications/batch \
  -H 'Content-Type: application/json' \
  -d '{
    "recipients": [1, 2],
    "channel": "SMS",
    "message": "Your order has shipped",
    "priority": 5,
    "transactional": false
  }'
```

Response: `202 Accepted` with `{ "jobId": 123, "enqueued": 2 }`.

## Quick start

```bash
docker-compose up --build -d
docker-compose run --rm app composer install
docker-compose run --rm app php artisan migrate --force
docker-compose run --rm app php artisan rabbitmq:setup-queue
docker-compose exec -d app php artisan queue:work --queue=notifications --tries=5 --timeout=120
docker-compose run --rm app php artisan test
```

Or run the full pipeline (build → services → migrations → RabbitMQ topology → worker → seed data → tests) with one command:

```bash
bash init.sh
```

- App: `http://localhost`
- RabbitMQ management: `http://localhost:15672` (`notification_user` / `notification_password`)
- Swagger UI: `http://localhost/api-docs`

## Repository layout

```
.
├── app/
│   ├── Enums/            # Channel, Status
│   ├── Jobs/             # NotificationJob (RabbitMQ consumer)
│   ├── Middleware/       # DeduplicationMiddleware
│   ├── Services/         # NotificationService, MessageProviderFactory, providers
│   └── UseCases/         # SendBatchNotification, GetJobStatus, GetSubscriberNotifications
├── docker/               # nginx + supervisor configs
├── routes/api.php        # API routes
├── tests/                # PHPUnit feature tests
├── docker-compose.yml
├── Dockerfile
├── init.sh               # full local bootstrap
└── seed-recipients.sh    # sample recipients for local testing
```

## Local quality checks

```bash
composer lint      # Laravel Pint
composer phpstan   # PHPStan
composer test      # PHPUnit
composer check     # lint + phpstan + test
```

## ADR

- [ADR-001: Async delivery via RabbitMQ with at-least-once semantics](docs/adr/001-async-delivery.md)
- [ADR-002: Redis-based deduplication for idempotent batch retries](docs/adr/002-deduplication.md)
- [ADR-003: Provider adapters behind a factory (Strategy)](docs/adr/003-provider-adapters.md)

## License

[MIT](LICENSE) © 2026 Aleksander Frolov
