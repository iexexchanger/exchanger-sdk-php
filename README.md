# iEXExchanger PHP SDK

A PHP 8.5 client for all 79 iEXExchanger Public API v3 operations and incoming v2 webhooks. [Operations by public method](tests/Fixtures/Contract/coverage.json) · [Russian quickstart](docs/quickstart.ru.md)

## Install from GitHub

Run these commands in your consuming project. The example uses Guzzle as
the PSR-18 transport and PSR-17 request factory.

```sh
composer config repositories.iexexchanger-sdk vcs https://github.com/iexexchanger/exchanger-sdk-php
composer require 'iexexchanger/exchanger-sdk-php:dev-main' 'guzzlehttp/guzzle:^7.10'
```

## Call the public and private endpoints

```php
use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Psr7\HttpFactory;
use IEXExchanger\Sdk\Api\RequestOptions;
use IEXExchanger\Sdk\Client;
use IEXExchanger\Sdk\Config;
use IEXExchanger\Sdk\Credentials;

$client = new Client(
    new Config(
        origin: 'https://exchange.example',
        credentials: new Credentials(bearerToken: $token, hmacSecret: $secret),
        locale: 'en',
    ),
    new HttpClient(['connect_timeout' => 5, 'timeout' => 10]),
    new HttpFactory(),
);

$public = $client->platform()->ping();
$signed = $client->platform()->privatePing(new RequestOptions(locale: 'ru'));

printf("%s %s\n", $signed->result->siteName, $signed->metadata->requestId);
```

Load `$token` and `$secret` from your application's secret store. The SDK sends credentials and HMAC v2 headers only for private operations. A fresh timestamp and nonce are generated for each private call. Public ping also works with a configuration that omits credentials.

Supply the installation origin, such as `https://exchange.example`, to `Config`. Each API method supplies its own path. For a loopback sandbox, enable `allowInsecureLoopback` in the configuration. The example uses Guzzle's PSR-18 `sendRequest()`, which returns redirects as HTTP responses. An injected transport must also return redirects, preserve the request as prepared, and run without automatic retries or debug logging.

Responses expose the typed result, localized message, and metadata. The metadata includes the HTTP status, request and correlation IDs, and the server timestamp when available. API rejections throw `ApiException` with the server's machine-readable `errorCode`. An unexpected HTTP response throws `ProtocolException`, and a failed HTTP exchange throws `TransportException`.

## Exchange and payment

Use `exchange()` for payment systems, routes, capabilities, quotes and simulation. Use `orders()` for preflight, execution, payment instructions, payment status and receipts.

```php
use IEXExchanger\Sdk\Api\Exchange\CreateOrderRequest;
use IEXExchanger\Sdk\Api\Exchange\QuoteRequest;

$pricing = new QuoteRequest(amount: '10', routeId: $routeId);
$quote = $client->exchange()->quote($pricing)->result;
$input = new CreateOrderRequest(
    quote: $pricing,
    fromRequisite: $fromRequisite,
    toRequisite: $toRequisite,
    snapshot: $quote->snapshot,
);
$preflight = $client->orders()->preflight($input)->result;
if (!$preflight->canCreateOrder) {
    throw new RuntimeException('Preflight declined the order.');
}

$body = $input->toJson();
// Persist the exact body and operation key together before sending them.
$created = $client->orders()->create($body, $operationKey);
```

Reuse the saved body and key after an ambiguous failure. For receipts, reuse the exact file bytes, filename and media type. The response metadata exposes `idempotencyReplayed`. Payment confirmation and provider-confirmed payment are separate fields.

List methods accept documented filters and pagination. With cursor pagination, keep the filters and sort and use the server's next cursor. Receipts return their own after-ID continuation. `RequestOptions` accepts a locale, correlation ID and an optional idempotency key on writes.

## Verification, partner and webhooks

- `verification()` handles order, identity and card verification, including single-file upload intents.
- `partner()` handles balance, exchanges, referrals and payouts. An omitted amount selects the available balance. Supply an exact decimal string and a durable operation key for a payout of a specific amount.
- `account()` exposes the integration's customer profile and reviews.
- `webhooks()` manages subscriptions and delivery history. For incoming events, construct `IEXExchanger\Sdk\Api\Webhooks\Verifier` with the subscription secret. Pass the original headers and raw body to `verify()` and store the authenticated event ID for deduplication.
- `platform()` exposes scopes, usage, health and the published contracts and schemas.

## Development checks

```sh
composer install
composer validate --strict
composer test
composer analyse
composer lint
```

Optional live testing uses `IEX_SDK_TEST_ORIGIN`, `IEX_SDK_TEST_BEARER_TOKEN`, and `IEX_SDK_TEST_HMAC_SECRET`. Set those environment variables for an isolated test installation, then run `composer test:live`. The test sends one public ping and two consecutive signed pings and checks the returned types and tracing identifiers.
