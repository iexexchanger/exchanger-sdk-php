# Changelog

## Unreleased · 0.2.0

- Released the SDK under the [MIT License](LICENSE).
- Built a new client with fourteen resources over one shared connection. The [integration guide](docs/workflows.md) covers configuration, checkout, recovery and incoming events.
- Moved HTTP transfers to Guzzle 8.9.1, Guzzle PSR-7 3.x and Promises 3.x. Applications can supply a dedicated client for middleware and tests. The SDK restricts transfers to the configured protocol and rejects default form encoders that would change signed bytes.
- Bound all 79 Public API operations to a native catalog generated from OpenAPI. Each operation owns its route template, authentication, body format and operation key policy.
- Introduced typed requests, result models, structured failures and tracing metadata. Monetary inputs preserve decimal precision and route snapshots carry the published form revision.
- Added bounded page traversal, standalone webhook verification and explicit recovery for saved writes.
- Reject unknown fields in saved payouts before submission. Omitted or null amounts still request the full balance.
- Verify the destination currency when a payout receipt supplies one. Historical receipts can still have a null currency.
- Stop pagination when a continuation changes the original ordering or fails to advance.
- Check that a verification lookup includes an order, a route or both payment systems before sending it.
- Snapshot nested form values before signing. Reject repeated JSON names, ambiguous replay headers and incomplete Guzzle responses before exposing a result.
- Validate calendar dates and signed counters on incoming webhooks. Keep envelope extensions and reject unexpected fields inside the event data.
- Keep PHPStan caches separate across checkouts. Composer archives include runtime classes, examples and documentation, with local tooling files excluded.
- Added eleven executable examples and public distribution checks. The API in this release requires updating application code before upgrading.

## v0.1.0 — 2026-12-05

- Pinned the CI Composer binary to version 2.11.3 and its published SHA-256 checksum.
- Converted unrepresentable route snapshots into sanitized protocol errors, keeping raw response data out of exception traces.
- Rejected overflowing JSON exponents in typed partner percentages instead of exposing infinite numeric values.
- Redacted customer order references from routine `VerificationQuery` diagnostics and signed-request exception traces while preserving the exact `toQuery()` representation.
- Redacted quote and upload-intent input objects from exception trace arguments.
- Redacted checkout links, payment requisites, file tokens, and raw result objects from routine `PaymentInstructions` and `FieldUpload` diagnostics; explicit result properties remain available.
- Redacted filenames and file bytes from ordinary `Upload` object and JSON diagnostics while preserving exact multipart signing and transmission.
- Bounded incoming webhook headers and event types before signature verification, and made the receiver example reject excess headers before reading the body.
- Redacted routine object and JSON diagnostics for sensitive request DTOs while preserving explicit `toPayload()` and `toJson()` wire methods.
- Stopped excessive response headers in the cURL callback before Guzzle builds the header map, and cleaned up aborted handles before another request.
- Bypassed environment HTTP proxies for explicitly enabled literal loopback origins.
- Rejected webhook event, webhook delivery, and order receipt pages above the server's 100-item maximum before hydrating items.
- Limited opt-in HTTP origins to literal IPv4 or IPv6 loopback addresses; `localhost` can no longer resolve to a remote plaintext destination.
- Rejected responses with more than 256 header fields or 64 KiB of parsed headers, and retained only bounded correlation diagnostics on header-limit errors.
- Disabled automatic response decompression in the built-in transport, requested identity encoding, and rejected compressed responses before body download so the response byte limit covers raw transferred entity bytes.
- Bounded opaque path identifiers before percent encoding, capped complete request paths before URL assembly, and hid rejected IDs from exception traces, preventing oversized caller input from exhausting a PHP worker or logs.
- Rejected dot navigation segments before path signing so cURL cannot send a normalized path that differs from the signed bytes.
- Removed raw typed-result and metadata arguments from malformed-response exception traces, including payment, account, and webhook hydration failures.
- Hid response metadata from exception traces when byte or JSON structure limits reject an incoming body.
- Redacted response metadata and arbitrary detail text from routine `ProtocolException` object and JSON diagnostics while preserving explicit metadata access.
- Redacted webhook callback URLs from endpoint object and JSON diagnostics while retaining explicit access to the exact URL.
- Redacted idempotency keys and customer review content from validation and transport traces and ordinary object debugging.
- Kept routine API exception messages and object/JSON diagnostics independent of server-provided error text, codes, and details; retained explicit access to localized text and the exact machine code.
- Limited outgoing JSON to a configurable 4 MiB by default, with escape-aware encoded-byte and structure preflight plus exact post-encode checks; rejected custom serializers that could expand after preflight.
- Checked dynamic request maps before converting arrays to JSON objects, preserving numeric field IDs while preventing oversized caller input from creating large temporary property tables.
- Limited multipart file contents to a configurable 64 MiB by default and streamed the wire body through temporary storage, preserving file-only signatures and valid 50 MB route-field uploads under a 128 MiB PHP memory limit.
- Redacted raw webhook receipt payloads and sensitive order, payout, file, and query inputs from exception trace arguments.
- Required ext-curl and libcurl 8.3.0 or newer for the built-in transport and selected Guzzle's cURL handler explicitly to prevent an unbounded PHP-stream response-header fallback.
- Limited response bytes to 2 MiB by default and added a configurable JSON structural token budget before decoding to avoid memory exhaustion on compact, wide payloads.
- Limited canonical query strings to 1,024 parameters, 64 KiB and 65,536 visited input entries before sorting or dispatch, including omitted nulls and empty arrays.
- Bounded intermediate query path allocation and skipped empty subtrees before constructing their names.
- Stopped oversized default Guzzle responses during download with a separate bounded sink for each request, preserving HTTP metadata on size errors.
- Protected API credentials and webhook signing secrets from object export and rejected serialization of objects that contain them.
- Added nine typed, executable examples using the default Guzzle transport and a bounded webhook receiver.
- Made Guzzle and its PSR-17 factory the built-in transport, with configurable connection and total timeouts and optional PSR-18 injection.
- Raised the static-analysis gate to PHPStan's maximum level and added typed nested API results for account, partner, verification, exchange, and platform operations.
- Made the API response size configurable and corrected PSR stream cursor handling for outgoing requests and incoming responses.
- Bounded incoming webhook verification, rejected ambiguous numeric header names and rounded fractional statuses, and documented the server's finite idempotency retention window.

- Added the PHP 8.5 API client with PSR-18 transport and a PSR-17 request factory.
- Added unsigned and HMAC v2 signed ping methods with typed results and HTTP metadata.
- Added contract tests and an opt-in smoke test for an isolated iEXExchanger installation.

- Covered all 79 HTTP operations across the platform, exchange, orders, verification, account, partner and webhook services.
- Added exact-byte request signing for nested query parameters, JSON, and single-file multipart uploads.
- Added caller-owned idempotency for order creation, receipt uploads and partner payouts, with replay metadata on responses.
- Added an independent incoming webhook verifier and a shared fixture signed by the API server.
- Added coverage checks against the pinned OpenAPI operation registry and an opt-in isolated sandbox scenario.
