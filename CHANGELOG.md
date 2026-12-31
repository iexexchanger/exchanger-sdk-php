# Changelog

## v0.2.1 — 2026-12-31

- Payment status now requires an explicit `current_status` field. A null value remains valid while the provider has no status to report.
- Upload responses must match the requested verification purpose or reservation. A commit with a different file size or an unfinished upload now raises a protocol error.
- Payment status rejects a confirmation flag that disagrees with its timestamp or a confirmation time without a valid date and time zone.
- The [integration guide](docs/workflows.md) covers upload recovery, provider confirmation and how to handle HTTP 409 during concurrent writes.

## v0.2.0 — 2026-12-31

`Exchanger` brings all 79 Public API v3 operations together in 14 typed resources. Configure Guzzle once, then pass an individual resource such as `$client->catalog` or `$client->history` to the part of your application that needs it.

### Breaking changes

Use PHP 8.5 with cURL and Composer 2. If your application pins Guzzle 7 or PSR-7 2.x, update those constraints to allow `guzzlehttp/guzzle` `^8.9.1` and `guzzlehttp/psr7` `^3.8`.

Replace `Client` and `Config` with `Exchanger` and `Configuration` in the `IEXExchanger\Sdk` namespace. Pass a dedicated Guzzle client through the `http` argument of `Configuration` if you use custom middleware.

| Task | 0.1.x | 0.2.0 |
| --- | --- | --- |
| Credential arguments | `bearerToken`, `hmacSecret` | `apiKey`, `secret` |
| Check credentials | `$client->platform()->privatePing()` | `$client->system->authenticate()` |
| Submit a saved order | `$client->orders()->create($body, $key)` | `$client->exchange->submit($body, $key)` |
| Read a response | `$reply->result`, `$reply->metadata` | `$reply->data`, `$reply->meta` |

### Working with the API

- Keep the decimal amount and the snapshot from `$client->exchange->quote()` together. `$client->exchange->preflight()` reports missing fields before an order is created.
- Save the bytes from `$order->json()` with the operation key. After a timeout, submit the same pair so the server can recognize a retry.
- Limit an order import with `$client->history->pages($maxPages, $query)`. The generator stops if the next page changes the sort order or fails to advance.
- Verify the original webhook body with `Webhooks\Verifier` in a receiver that has no API credentials.

### Validation and recovery

- Guzzle sends the signed request body unchanged. The client rejects conflicting request encoders, ambiguous replay headers and incomplete responses.
- The webhook verifier checks calendar dates and signed counters while allowing new envelope fields.
- Saved payout requests reject unknown fields. An omitted or null amount still requests the full balance. The client checks the currency when present and accepts historical receipts with a null currency.
- Verification lookups require an order, a route or both payment systems.

See the [integration guide](docs/workflows.md) for the full workflow. This version is released under the [MIT License](LICENSE).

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
