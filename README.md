# iEXExchanger for PHP

Build a server-side checkout for an iEXExchanger installation. Find an exchange route, show the customer a quote and check their form before submitting an order. The client covers Public API v3. A standalone verifier handles incoming v2 webhooks.

[API reference](docs/api.md) · [Integration guide](docs/workflows.md) · [Examples](examples/README.md)

## Install

Use PHP 8.5 with the cURL extension and Composer 2. The SDK requires [Guzzle 8](https://github.com/guzzle/guzzle/tree/8.9/docs) from version 8.9.1. Composer installs its PSR-7 and Promises packages automatically.

```sh
composer require iexexchanger/exchanger-sdk-php
```

**Upgrading from 0.1.x?** Version 0.2 changes the client constructor, resource methods and response fields. Review the [migration table](CHANGELOG.md#breaking-changes) before upgrading.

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

if ($review->canCreateOrder) {
    $body = $order->json();
    echo 'Ready for customer approval', PHP_EOL;
}
```

Preflight checks the proposed order without creating it. Use `$client->catalog->capabilities(17)` to discover required fields and uploads. Repeat preflight after completing the form.

Once the customer confirms the terms, save `$body` and a unique operation key together. Use that pair for `$client->exchange->submit($body, $key)`. The [submission example](examples/08-create-order.php) reads an already prepared request from disk.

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
