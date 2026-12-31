# Running the PHP examples

Use PHP 8.5 with the Composer dependencies installed. Run these scripts from
the SDK root. Set your test installation's HTTPS origin without `/api/v3`.
For a local HTTP sandbox only, choose a numeric loopback address and set
`IEX_SDK_ALLOW_INSECURE_LOOPBACK=1`.

```sh
composer install
export IEX_SDK_ORIGIN=https://exchange.example
php examples/01-public-ping.php
```

[01](01-public-ping.php) needs no credentials. [09](09-webhook-receiver.php)
verifies notifications with a separate secret. For all other scripts, provide
`IEX_SDK_BEARER_TOKEN` and `IEX_SDK_HMAC_SECRET` through your secret store.
See [API permissions](../docs/api.md) for each call.

## Explore the installation

| Script | Result | Additional settings |
| --- | --- | --- |
| [02-signed-ping.php](02-signed-ping.php) | Authentication status and request ID | None |
| [03-catalog.php](03-catalog.php) | A page of payment systems and exchange routes | None |
| [04-quote.php](04-quote.php) | Exact amounts and rate | `IEX_SDK_ROUTE_ID`, `IEX_SDK_AMOUNT` |
| [05-order-status.php](05-order-status.php) | Current state and amounts | `IEX_SDK_ORDER_ID` |
| [06-partner-balance.php](06-partner-balance.php) | Available and held balance, payout count | Partner statistics scope |
| [07-preflight.php](07-preflight.php) | Eligibility, missing fields and validation codes | Quote settings and optional accounts |
| [10-order-pages.php](10-order-pages.php) | Paid and completed order counts | None |
| [11-route-form.php](11-route-form.php) | Direction field options and conditional requirements | Route ID and optional selection |

Choose an enabled route from the catalog and replace `123` below. Pass the
give amount as a positive decimal string to preserve every digit.

```sh
php examples/02-signed-ping.php
php examples/03-catalog.php
export IEX_SDK_ROUTE_ID=123
export IEX_SDK_AMOUNT=10.50
php examples/04-quote.php
php examples/07-preflight.php
```

Example 07 gets its own fresh quote, attaches the snapshot to a draft and
runs preflight. Set `IEX_SDK_INCOME_ACCOUNT` and `IEX_SDK_OUTCOME_ACCOUNT`
when the route needs payment details. A successful HTTP response can still
identify missing fields. Inspect `allowed` before continuing.

Example 11 passes `Route::id()` to `catalog->capabilities()` and evaluates
a selection within `direction_fields` locally. Replace
the sample key and option with a pair from your route. Keep option values
as strings, including leading zeros.

```sh
IEX_SDK_FIELD_KEY=bank IEX_SDK_FIELD_VALUE=007 php examples/11-route-form.php
```

## Create an order

**Only [08-create-order.php](08-create-order.php) creates an order.** Complete
the draft in your application. Run preflight again after changes. Once
`$review->allowed` is true, build
`Input\NewOrder` with the reviewed inputs and `snapshot: $review->snapshot`.
Save the exact bytes returned by `$order->json()` privately alongside a new
idempotency key before sending.

Set `IEX_SDK_ORDER_BODY_FILE` to this JSON file (up to 1 MiB) and
`IEX_SDK_IDEMPOTENCY_KEY` to its paired key. Verify the target installation
and allow writes for this command only.

```sh
IEX_SDK_ALLOW_WRITES=1 php examples/08-create-order.php
```

If a timeout leaves the result uncertain, look up the order when possible.
A retry must reuse the same file bytes and key. The client signs each HTTP
attempt separately.

## Resume a history scan

Example 10 follows at most three pages of 25 orders. Exiting the loop stops
further requests. After committing each page, privately store
`$reply->meta->pagination->next_cursor` when `has_more` is true. Resume with
`Page::cursor` and the same filters, page size and sort.

## Receive webhooks locally

Set `IEX_SDK_WEBHOOK_SECRET` to the subscription secret and start the router.

```sh
php -S 127.0.0.1:8081 examples/09-webhook-receiver.php
```

The router accepts `POST /webhook`, reads up to 1 MiB of raw payload and
authenticates the request before returning the event ID and type.
For production, use HTTPS, preserve the original body, and reject duplicate
signed headers at ingress if your server combines or drops them. Store each
verified event ID under a unique constraint in the transaction that applies
the event or queues it for processing.
