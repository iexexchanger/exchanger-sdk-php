# Changelog

## v0.3.0 — 2026-12-31

This release covers all 73 operations in OpenAPI 5.0.0. The base path remains `/api/v3`. Upgrade the server and client together.

Use a distinct idempotency key for each new order, receipt or payout. When retrying the same operation, reuse its key and original request bytes. See [Recover a write after a timeout](docs/workflows.md#recover-a-write-after-a-timeout).

### Breaking changes

- Use `$client->catalog->resolve($selector)` for route details and `$client->catalog->capabilities($selector)` for the checkout form. Both take `Route::id()` or `Route::pair()` and send the selection in the query string.
- `resolve()` returns an `OperationContract` directly. Read endpoints, currency fields and dynamic form rules from its `contract` property.
- Use `fixed` or `floating` for a rate choice. Numeric selections are rejected in typed and saved requests. Omit the choice to use the route default.
- Rate options and calculated prices are keyed by mode. Route capabilities expose an optional description and retain the separate fee catalog.
- Use `$client->orders->find($id)` for an individual order and its status, including orders from history. Use `$client->orders->summary($id)` for polling.
- Read `allowed` as the preflight decision for both direct checks and simulations.
- Quote responses expose available fees in `selectorFees` and applied selections in `adjustments->selectedFees`. They no longer expose an internal order draft.
- Use `$client->orders->cancel()` for cancellation. The API accepts only `POST /private/exchange/orders/{order}/cancel`.
- For quotes and orders, select a route by `route_id` or supply both currency sides. Identify each side by its currency ID or code.
- Build forms from each route field’s canonical key. The typed schema omits alternate input names that cannot be submitted.
- Use the upload UUID for file status, commits and verification forms. Identity lookups require the public reference returned by the manual verification service.
- Select verification requirements by exactly one order, route or complete payment system pair. Identity submissions require at least one answer or document field.
- Identity results expose the submission status and review. Lookups verify that the response belongs to the requested submission.
- Saved quotes and orders reject unknown top-level fields before Guzzle sends a request. The same input limits apply to typed and saved orders, including a maximum of 128 fee selections.
- Supply an order reference or currency ID for a standalone card check. For a card submitted through an order, the request path supplies the reference.
- When reserving an order upload, provide a nonblank resource ID. Explicit upload limits start at 1,024 bytes. The client validates resource names, field keys and extension lengths before dispatch.
- Incomplete fee catalogs and missing preflight requirements raise a protocol error. An API error must include `error.details` as an object or JSON null.
- The webhook models validate the payload version and signing algorithm when supplied.
- Webhook subscriptions accept 1–50 events of up to 120 characters each. Updates can select v2 independently. Webhook paths, delivery filters and targeted test requests require UUIDs.

### Examples

- The route form example distinguishes an empty string from a missing choice.

## v0.2.1 — 2026-12-31

- Payment status now requires an explicit `current_status` field. A null value remains valid while the provider has no status to report.
- Upload responses must match the requested verification purpose or reservation. A commit with a different file size or an unfinished upload now raises a protocol error.
- Payment status rejects a confirmation flag that disagrees with its timestamp or a confirmation time without a valid date and time zone.
- The [integration guide](docs/workflows.md) covers upload recovery, provider confirmation and how to handle HTTP 409 during concurrent writes.

## v0.2.0 — 2026-12-31

`Exchanger` brings all 79 Public API v3 operations together in 14 typed resources. Configure Guzzle once, then pass an individual resource such as `$client->catalog` or `$client->history` to the part of your application that needs it.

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

[Earlier releases](https://github.com/iexexchanger/exchanger-sdk-php/releases)
