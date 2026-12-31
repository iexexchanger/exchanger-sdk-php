# iEXExchanger for PHP

Build a server-side checkout for an iEXExchanger installation. Find an exchange route, show the customer a quote and check their form before submitting an order. The client covers Public API v3. A standalone verifier handles incoming v2 webhooks.

[API reference](docs/api.md) · [Integration guide](docs/workflows.md) · [Examples](examples/README.md)

## Install

This checkout targets **OpenAPI 5.0.0** at `/api/v3`. To try the changes before release, run the [examples from this checkout](examples/README.md) against a server with the same contract. The installation command below selects the published release. Check the [changelog](CHANGELOG.md) for differences.

Use PHP 8.5 with the cURL extension and Composer 2. The SDK requires [Guzzle 8](https://github.com/guzzle/guzzle/tree/8.9/docs) from version 8.9.1. Composer installs its PSR-7 and Promises packages automatically.

```sh
composer require iexexchanger/exchanger-sdk-php
```

## Check your connection

Set `IEX_SDK_ORIGIN` to the HTTPS origin of your installation, such as `https://exchange.example`. The client adds `/api/v3`. Load the token and its matching signing secret from your server environment.

```php
<?php

declare(strict_types=1);

use IEXExchanger\Sdk\Configuration;
use IEXExchanger\Sdk\Credentials;
use IEXExchanger\Sdk\Exchanger;

require __DIR__.'/vendor/autoload.php';

$client = new Exchanger(new Configuration(
    origin: (string) getenv('IEX_SDK_ORIGIN'),
    credentials: new Credentials(
        apiKey: (string) getenv('IEX_SDK_BEARER_TOKEN'),
        secret: (string) getenv('IEX_SDK_HMAC_SECRET'),
    ),
));

$ping = $client->system->authenticate();
printf("%s · %s\n", $ping->data->siteName, $ping->data->status);
```

All resources share the same Guzzle client and credentials. Reuse the configured `Exchanger` for the same account. See [connection settings](docs/workflows.md#configure-once-and-scope-each-call) to supply your own Guzzle stack or set options for just one request.

For a public availability check, omit `credentials` and use `$client->system->check()`.

## Quote an exchange

Read `$client->catalog->routes()->data` to pick an active direction. Replace `17` with its route ID. Pass decimal amounts as strings to preserve their precision.

```php
use IEXExchanger\Sdk\Input\NewOrder;
use IEXExchanger\Sdk\Input\Quote;
use IEXExchanger\Sdk\Input\Route;

$pricing = new Quote(amount: '10.50', route: Route::id(17));
$offer = $client->exchange->quote($pricing)->data;

echo 'Customer receives ', $offer->quote->amounts->receive, PHP_EOL;

$order = new NewOrder(quote: $pricing, snapshot: $offer->snapshot);
$review = $client->exchange->preflight($order)->data;

if ($review->allowed) {
    $body = $order->json();
    echo 'Ready for customer approval', PHP_EOL;
}
```

Preflight checks the proposed order without creating it. If `$review->allowed` is false, inspect `$review->missingFields` and `$review->validationIssues`. Use `$client->catalog->capabilities(Route::id(17))` to discover required fields and uploads. Repeat preflight after completing the form.

### Discover route terms and required fields

Use `Route::id(17)` when the customer has chosen a route. With an ordered pair, pass `Route::pair('BTC', 'USD')` for currency codes or `Route::pair(7, 8)` for currency IDs. Each side can use its own identifier type.

```php
$selector = Route::id(17);
$details = $client->catalog->resolve($selector)->data;
$capabilities = $client->catalog->capabilities($selector)->data;
```

`resolve()` returns an `OperationContract`. Read `$details->contract->dynamicFields` for form rules and `$details->snapshot` for the matching revision. Check `$capabilities->actions` and `$capabilities->files` before offering an action or upload.

### Choose a rate

Read `$details->route->rate` to determine whether the customer can choose a rate. For a selectable route, show the `fixed` and `floating` choices and respect each fee's `isDisplayed` flag. The fee is text and can contain a signed percentage. Pass the chosen name in `typeRate`. Omit it to use the route default.

```php
$rate = $details->route->rate;
if ($rate?->selectable) {
    $pricing = new Quote(amount: '10.50', route: $selector, typeRate: 'floating');
    $quote = $client->exchange->quote($pricing)->data->quote;
    echo $quote->rate->modes['floating']->display ?? $quote->rate->value, PHP_EOL;
}
```

Use `value` for the exact price and `display` for the formatted text. A rate without choices has an empty mode map. In saved JSON, `type_rate` accepts `"fixed"`, `"floating"` or `null`. Valid replay bytes are preserved.

## Submit and track an order

After the customer approves the terms, store the exact bytes from `$order->json()` together with a unique operation key. Call the first function from a worker that has loaded this pair. Save the returned public ID before scheduling a status check.

```php
function submitApprovedOrder(Exchanger $client, string $body, string $key): string
{
    $reply = $client->exchange->submit($body, $key);

    return $reply->data->publicId;
}

function readOrderState(Exchanger $client, string $publicId): string
{
    return $client->orders->summary($publicId)->data->status->key;
}
```

If submission times out, [retry with the same bytes and key](docs/workflows.md#recover-a-write-after-a-timeout). For a complete record, call `$reply = $client->orders->find($publicId)` and read `$reply->data->status` alongside the amounts. Use `summary()` when polling for state changes. See the runnable examples for [submission](examples/08-create-order.php) and [tracking](examples/05-order-status.php).

## Read order history

```php
use IEXExchanger\Sdk\Page;

$start = Page::cursor(perPage: 25);
foreach ($client->history->pages(4, $start) as $page) {
    foreach ($page->data as $order) {
        echo $order->publicId, PHP_EOL;
    }
}
```

This loop requests at most four pages. Each iteration carries its own response metadata. Breaking out of the outer loop stops further requests. Use `$client->history->list()` for a single page.

## Handle failures

Catch the exceptions in `IEXExchanger\Sdk\Exception` at the boundary of your application.

| Exception | What to do |
| --- | --- |
| `InputException` | Correct the local configuration or input before trying again. |
| `ApiException` | Branch on `errorCode`. Use `localizedMessage` for display and `meta->requestId` for support. |
| `TransportException` | Check connectivity and reconcile any pending write. |
| `ProtocolException` | Record the request ID when available and investigate the unexpected response. |

A timeout can occur after the server commits an order. Keep the original key and request bytes until you know the outcome. See [recovery and webhook processing](docs/workflows.md) before enabling writes.

## License

This SDK is available under the [MIT License](LICENSE).
