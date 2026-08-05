# ADR-003: Provider adapters behind a factory (Strategy)

- **Status:** accepted
- **Date:** 2026-08-05
- **Author:** Aleksander Frolov

## Context

The service supports multiple channels (SMS, email) and may switch between real gateways or mocks depending on environment. Channel and provider choices must not leak into the worker logic.

## Decision

- Define a single `MessageProviderInterface` contract (`send()` + channel support check).
- Implement one adapter per provider (`SmsProviderMock`, `EmailProviderMock` for local/testing; real gateways implement the same interface).
- `MessageProviderFactory` resolves the provider by channel name — the worker depends only on the interface.

## Consequences

- **Positive:** adding a provider or a channel is a single-class change; tests use mocks without infrastructure.
- **Negative:** indirection layer — worth it because provider switching is the most frequent integration change in notification systems.
- **Related:** mirror of the payment-acquirer rotation pattern used in production billing cores (multi-provider failover).
