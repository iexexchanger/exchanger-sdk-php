# Changelog

## Unreleased

### Breaking changes

- For quotes and orders, select a route by `route_id` or supply both currency sides. Identify each side by its currency ID or code.
- Build forms from each route field’s canonical key. The typed schema omits alternate input names that cannot be submitted.
- Use the upload UUID for file status, commits and verification forms. Identity lookups require the public reference returned by the manual verification service.
- Identity results expose the submission status and review. Lookups verify that the response belongs to the requested submission.
- Saved quotes and orders reject unknown top-level fields before Guzzle sends a request. Fee selections must be a list of choices.
- The webhook models validate the payload version and signing algorithm when supplied.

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
