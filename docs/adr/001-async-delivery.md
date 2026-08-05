# ADR-001: Async delivery via RabbitMQ with at-least-once semantics

- **Status:** accepted
- **Date:** 2026-08-05
- **Author:** Aleksander Frolov

## Context

The API must accept large notification batches without blocking on slow provider calls (SMS gateways, email relays). Delivery must survive partial infrastructure failures without losing messages.

## Decision

Separate the HTTP layer from delivery:

1. `POST /api/v1/notifications/batch` validates input, persists each notification with status `in_queue`, and publishes a job to RabbitMQ.
2. A queue worker (`queue:work`) consumes jobs and handles the actual delivery.
3. Worker acknowledgements are emitted only after the result is persisted — failed attempts requeue the message (at-least-once).

## Consequences

- **Positive:** API latency is bounded by broker publish, not provider latency; load spikes are absorbed by the queue; workers scale horizontally.
- **Negative:** delivery is eventually consistent; consumers must be idempotent (see ADR-002).
- **Trade-off:** exactly-once is impossible across network boundaries; we accept at-least-once and neutralize duplicates at the business-logic level.
