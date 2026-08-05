# ADR-002: Redis-based deduplication for idempotent batch retries

- **Status:** accepted
- **Date:** 2026-08-05
- **Author:** Aleksander Frolov

## Context

At-least-once delivery (ADR-001) means the same job can be delivered more than once. A retried batch request must not produce duplicate SMS/email messages.

## Decision

Before delivering, compute a content hash of the notification (`recipient + channel + message`). Store it in Redis under `dedup:{hash}` with TTL. If the key already exists, mark the notification as `delivered` (duplicate) and skip provider calls.

## Consequences

- **Positive:** duplicate deliveries are impossible even when the API or the worker retries; TTL bounds memory growth.
- **Negative:** requires Redis availability at delivery time; hash collisions are improbable but must be handled (compare original notification id stored in the dedup value).
- **Alternative rejected:** DB unique index on content hash — heavier writes on the hot path and awkward TTL semantics.
