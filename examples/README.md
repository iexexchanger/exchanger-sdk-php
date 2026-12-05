# Executable examples

Each numbered file demonstrates one API task. Run the scripts from this
repository's root after `composer install` with PHP 8.5 or later. The examples
use the SDK's default Guzzle transport, read settings from environment
variables, and print selected result fields rather than credentials.

```sh
export IEX_SDK_ORIGIN=https://exchange.example
php examples/01-public-ping.php
```

For signed examples, provide `IEX_SDK_BEARER_TOKEN` and
`IEX_SDK_HMAC_SECRET` through your local secret source. The origin is the
installation origin; the SDK adds `/api/v3`. For a local HTTP sandbox only,
set `IEX_SDK_ALLOW_INSECURE_LOOPBACK=1`.

| File | Task | Additional input |
| --- | --- | --- |
| `01-public-ping.php` | Check API availability without credentials | None |
| `02-signed-ping.php` | Check Bearer and HMAC v2 credentials | Signed credentials |
| `03-catalog.php` | Read one page of payment systems and routes | Signed credentials |
| `04-quote.php` | Quote an exact give amount | `IEX_SDK_ROUTE_ID`, `IEX_SDK_AMOUNT` |
| `05-order-status.php` | Read an order's state and exact amounts | `IEX_SDK_ORDER_ID` |
| `06-partner-balance.php` | Read partner balance and payout count | Partner scope |
| `07-preflight.php` | Inspect route requirements without creating an order | Route ID, amount; optional requisites |
| `08-create-order.php` | Send a prepared order with a durable idempotency key | Prepared JSON file and explicit write switch |
| `09-webhook-receiver.php` | Verify incoming v2 notifications with a bounded body read | Separate webhook secret |

For example, inspect a quote and preflight the same route:

```sh
export IEX_SDK_ROUTE_ID=123
export IEX_SDK_AMOUNT=10.50
php examples/04-quote.php
php examples/07-preflight.php
```

`IEX_SDK_AMOUNT` must be a decimal string. `07-preflight.php` also accepts
`IEX_SDK_FROM_REQUISITE` and `IEX_SDK_TO_REQUISITE`. Route contracts may require
other fields; inspect the missing fields and published capabilities before
adapting an order form. Obtain a fresh quote when its snapshot expires.

## Creating an order

`08-create-order.php` takes an already prepared body. In your application,
build a `CreateOrderRequest`, call `orders()->preflight()`, then save the exact
bytes from `CreateOrderRequest::toJson()` together with a new idempotency key
before the first create attempt. Set `IEX_SDK_ORDER_BODY_FILE` to that saved
file and `IEX_SDK_IDEMPOTENCY_KEY` to the paired key. Sending requires an
explicit switch:

```sh
IEX_SDK_ALLOW_WRITES=1 php examples/08-create-order.php
```

The example reads at most 1 MiB from the prepared file. If the outcome is
unknown after a transport failure, look up the order or retry with the same
file bytes and key. Keep prepared files private because they can contain
customer requisites.

## Receiving webhooks

Set `IEX_SDK_WEBHOOK_SECRET` to the separate subscription secret and run:

```sh
php -S 127.0.0.1:8081 examples/09-webhook-receiver.php
```

The router accepts POST requests, limits the raw read to 1 MiB, and verifies
the exact bytes and signed headers. It only returns the verified event ID and
type. A production consumer must persist the event ID with a unique constraint
before performing business work. Terminate HTTPS at a trusted ingress and
preserve signed headers and body bytes.
