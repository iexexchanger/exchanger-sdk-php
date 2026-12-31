<?php

declare(strict_types=1);

use IEXExchanger\Sdk\Examples\Console;
use IEXExchanger\Sdk\Exchanger;
use IEXExchanger\Sdk\Input\Quote;
use IEXExchanger\Sdk\Input\Route;

require __DIR__.'/Console.php';

/**
 * Quote the amount the customer gives on the selected route. The SDK expects
 * a decimal string and returns both amounts and the rate as text. Keep the
 * snapshot with the inputs when continuing to preflight in your application.
 */
Console::run(static function (Exchanger $client): array {
    $routeId = Console::routeId();
    $pricing = new Quote(amount: Console::required('IEX_SDK_AMOUNT'), route: Route::id($routeId));
    $preview = $client->exchange->quote($pricing)->data->quote;

    return [
        'route' => $routeId,
        'give' => $preview->amounts->give,
        'receive' => $preview->amounts->receive,
        'rate' => $preview->rate->value,
    ];
});
