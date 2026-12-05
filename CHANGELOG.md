# Changelog

## v0.1.0 — 2026-12-05

- Stopped oversized default Guzzle responses during download with a separate bounded sink for each request, preserving HTTP metadata on size errors.
- Protected API credentials and webhook signing secrets from object export and rejected serialization of objects that contain them.
- Added nine typed, executable examples using the default Guzzle transport and a bounded webhook receiver.
- Made Guzzle and its PSR-17 factory the built-in transport, with configurable connection and total timeouts and optional PSR-18 injection.
- Raised the static-analysis gate to PHPStan's maximum level and added typed nested API results for account, partner, verification, exchange, and platform operations.
- Raised the configurable API response limit to 128 MiB and corrected PSR stream cursor handling for outgoing requests and incoming responses.
- Bounded incoming webhook verification, rejected ambiguous numeric header names and rounded fractional statuses, and documented the server's finite idempotency retention window.

- Added the PHP 8.5 API client with PSR-18 transport and a PSR-17 request factory.
- Added unsigned and HMAC v2 signed ping methods with typed results and HTTP metadata.
- Added contract tests and an opt-in smoke test for an isolated iEXExchanger installation.

- Covered all 79 HTTP operations across the platform, exchange, orders, verification, account, partner and webhook services.
- Added exact-byte request signing for nested query parameters, JSON, and single-file multipart uploads.
- Added caller-owned idempotency for order creation, receipt uploads and partner payouts, with replay metadata on responses.
- Added an independent incoming webhook verifier and a shared fixture signed by the JPcoin server implementation.
- Added coverage checks against the pinned OpenAPI operation registry and an opt-in isolated sandbox scenario.
