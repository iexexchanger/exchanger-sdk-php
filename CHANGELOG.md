# Changelog

## Unreleased

- Added the PHP 8.5 API client with PSR-18 transport and a PSR-17 request factory.
- Added unsigned and HMAC v2 signed ping methods with typed results and HTTP metadata.
- Added contract tests and an opt-in smoke test for an isolated iEXExchanger installation.

- Covered all 79 HTTP operations across the platform, exchange, orders, verification, account, partner and webhook services.
- Added exact-byte request signing for nested query parameters, JSON, and single-file multipart uploads.
- Added caller-owned idempotency for order creation, receipt uploads and partner payouts, with replay metadata on responses.
- Added an independent incoming webhook verifier and a shared fixture signed by the iEXExchanger server implementation.
- Added coverage checks against the pinned OpenAPI operation registry for all published HTTP operations.
